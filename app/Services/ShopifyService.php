<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ShopifyService
{
    protected string $baseUrl;
    protected string $token;
    protected string $collectionId;
    protected string $apiVersion;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.shopify.store_url'), '/');
        $this->token = config('services.shopify.access_token');
        $this->collectionId = config('services.shopify.collection_id');
        $this->apiVersion = config('services.shopify.api_version', '2025-01');
    }

    protected function client()
    {
        return Http::withHeaders([
            'X-Shopify-Access-Token' => $this->token,
            'Content-Type' => 'application/json',
        ])->baseUrl("{$this->baseUrl}/admin/api/{$this->apiVersion}");
    }

    /**
     * Look up an existing product by its handle. Returns the product array or null.
     */
    public function findProductByHandle(string $handle): ?array
    {
        $response = $this->client()->get('/products.json', [
            'handle' => $handle,
            'limit' => 1,
        ]);

        $this->throwIfFailed($response, "Lookup product by handle [{$handle}]");

        $products = $response->json('products') ?? [];

        return $products[0] ?? null;
    }

    /**
     * Create a new product in Shopify.
     */
    public function createProduct(array $payload): array
    {
        $response = $this->client()->post('/products.json', [
            'product' => $payload,
        ]);

        $this->throwIfFailed($response, "Create product [{$payload['handle']}]");

        return $response->json('product');
    }

    /**
     * Update an existing product in Shopify.
     */
    public function updateProduct(int $shopifyProductId, array $payload): array
    {
        $response = $this->client()->put("/products/{$shopifyProductId}.json", [
            'product' => $payload,
        ]);

        $this->throwIfFailed($response, "Update product [{$shopifyProductId}]");

        return $response->json('product');
    }

    /**
     * Attach a product to the configured collection (custom collection "collect" endpoint).
     */
    public function addToCollection(int $shopifyProductId): void
    {
        if (empty($this->collectionId)) {
            return;
        }

        $response = $this->client()->post('/collects.json', [
            'collect' => [
                'product_id' => $shopifyProductId,
                'collection_id' => $this->collectionId,
            ],
        ]);

        // 422 here usually just means it's already in the collection - safe to ignore.
        if ($response->status() === 422) {
            Log::channel('shopify')->info('Product already in collection or collect rejected', [
                'product_id' => $shopifyProductId,
                'response' => $response->json(),
            ]);
            return;
        }

        $this->throwIfFailed($response, "Add product [{$shopifyProductId}] to collection [{$this->collectionId}]");
    }

    /**
     * Build the Shopify product payload from a mapped CSV row.
     */
    public function buildPayloadFromRow(array $row): array
    {
        return [
            'title' => $row['title'] ?? '',
            'handle' => $row['handle'] ?? null,
            'body_html' => $row['body_html'] ?? '',
            'vendor' => $row['vendor'] ?? '',
            'product_type' => $row['product_type'] ?? '',
            'tags' => $row['tags'] ?? '',
            'published' => filter_var($row['published'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'variants' => [[
                'sku' => $row['sku'] ?? '',
                'price' => $row['price'] ?? '0.00',
                'compare_at_price' => $row['compare_at_price'] ?? null,
                'requires_shipping' => filter_var($row['requires_shipping'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'taxable' => filter_var($row['taxable'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'inventory_management' => $row['inventory_tracker'] ?? 'shopify',
                'inventory_quantity' => (int) ($row['inventory_qty'] ?? 0),
                'inventory_policy' => $row['inventory_policy'] ?? 'deny',
                'fulfillment_service' => $row['fulfillment_service'] ?? 'manual',
                'weight' => (float) ($row['weight'] ?? 0),
                'weight_unit' => $row['weight_unit'] ?? 'kg',
            ]],
            'images' => !empty($row['image_src']) ? [[
                'src' => $row['image_src'],
                'position' => (int) ($row['image_position'] ?? 1),
                'alt' => $row['image_alt'] ?? null,
            ]] : [],
        ];
    }

    protected function throwIfFailed($response, string $context): void
    {
        if ($response->failed()) {
            Log::channel('shopify')->error("Shopify API call failed: {$context}", [
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);

            throw new RuntimeException(
                "{$context} failed with status {$response->status()}: " . json_encode($response->json())
            );
        }
    }
}
