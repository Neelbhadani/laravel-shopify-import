<?php

namespace App\Jobs;

use App\Models\ImportErrorLog;
use App\Models\ProductImport;
use App\Models\Upload;
use App\Notifications\ImportFinishedNotification;
use App\Services\ShopifyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;
use Throwable;

class ProcessCsvImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 900;

    public function __construct(public Upload $upload)
    {
    }

    public function handle(ShopifyService $shopify): void
    {
        $this->upload->update(['status' => 'processing']);
        Log::channel('imports')->info("Started processing upload #{$this->upload->id}", [
            'file' => $this->upload->original_filename,
        ]);

        try {
            $csv = Reader::createFromPath(Storage::path($this->upload->stored_path), 'r');
            $csv->setHeaderOffset(0);
            $records = $csv->getRecords();

            $rowNumber = 0;
            $successCount = 0;
            $failedCount = 0;
            $totalRows = 0;

            foreach ($records as $record) {
                $rowNumber++;
                $totalRows++;
                $this->processRow($shopify, $record, $rowNumber, $successCount, $failedCount);
            }

            $this->upload->update([
                'total_rows' => $totalRows,
                'processed_rows' => $totalRows,
                'success_count' => $successCount,
                'failed_count' => $failedCount,
                'status' => $failedCount > 0 ? 'completed_with_errors' : 'completed',
            ]);

            Log::channel('imports')->info("Finished upload #{$this->upload->id}", [
                'success' => $successCount,
                'failed' => $failedCount,
            ]);

            Notification::route('mail', config('mail.admin_address', config('mail.from.address')))
                ->notify(new ImportFinishedNotification($this->upload->fresh()));

        } catch (Throwable $e) {
            $this->upload->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            ImportErrorLog::create([
                'upload_id' => $this->upload->id,
                'level' => 'error',
                'message' => 'Fatal error while reading/processing CSV: ' . $e->getMessage(),
            ]);

            Log::channel('imports')->error("Upload #{$this->upload->id} failed fatally", [
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function processRow(ShopifyService $shopify, array $record, int $rowNumber, int &$successCount, int &$failedCount): void
    {
        $mapped = $this->mapRow($record);

        $productImport = ProductImport::create([
            'upload_id' => $this->upload->id,
            'row_number' => $rowNumber,
            'handle' => $mapped['handle'] ?? null,
            'title' => $mapped['title'] ?? null,
            'sku' => $mapped['sku'] ?? null,
            'raw_data' => $record,
            'status' => 'processing',
        ]);

        try {
            if (empty($mapped['title']) || empty($mapped['handle'])) {
                throw new \InvalidArgumentException('Row is missing a required Title or Handle column.');
            }

            $payload = $shopify->buildPayloadFromRow($mapped);

            $existing = $shopify->findProductByHandle($mapped['handle']);

            if ($existing) {
                $product = $shopify->updateProduct($existing['id'], $payload);
                $finalStatus = 'updated';
            } else {
                $product = $shopify->createProduct($payload);
                $finalStatus = 'success';
            }

            $shopify->addToCollection($product['id']);

            $productImport->update([
                'shopify_product_id' => $product['id'],
                'status' => $finalStatus,
            ]);

            $successCount++;

            Log::channel('imports')->info("Row {$rowNumber} imported", [
                'handle' => $mapped['handle'],
                'shopify_product_id' => $product['id'],
                'action' => $finalStatus,
            ]);

        } catch (Throwable $e) {
            $productImport->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            ImportErrorLog::create([
                'upload_id' => $this->upload->id,
                'product_import_id' => $productImport->id,
                'level' => 'error',
                'message' => "Row {$rowNumber} ({$productImport->handle}): " . $e->getMessage(),
            ]);

            $failedCount++;

            Log::channel('imports')->error("Row {$rowNumber} failed", [
                'handle' => $mapped['handle'] ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Normalize CSV headers (Shopify export style) into snake_case keys our service expects.
     */
    protected function mapRow(array $record): array
    {
        $get = fn (string $key) => $record[$key] ?? null;

        return [
            'handle' => $get('Handle'),
            'title' => $get('Title'),
            'body_html' => $get('Body HTML') ?? $get('Body (HTML)'),
            'vendor' => $get('Vendor'),
            'product_type' => $get('Product Type'),
            'tags' => $get('Tags'),
            'published' => $get('Published'),
            'sku' => $get('Variant SKU'),
            'price' => $get('Variant Price'),
            'compare_at_price' => $get('Variant Compare At Price'),
            'requires_shipping' => $get('Variant Requires Shipping'),
            'taxable' => $get('Variant Taxable'),
            'inventory_tracker' => $get('Variant Inventory Tracker'),
            'inventory_qty' => $get('Variant Inventory Qty'),
            'inventory_policy' => $get('Variant Inventory Policy'),
            'fulfillment_service' => $get('Variant Fulfillment Service'),
            'weight' => $get('Variant Weight'),
            'weight_unit' => $get('Variant Weight Unit'),
            'image_src' => $get('Image Src'),
            'image_position' => $get('Image Position'),
            'image_alt' => $get('Image Alt Text'),
        ];
    }
}
