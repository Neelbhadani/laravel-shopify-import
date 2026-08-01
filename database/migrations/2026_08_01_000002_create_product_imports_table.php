<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upload_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('handle')->nullable();
            $table->string('title')->nullable();
            $table->string('sku')->nullable();
            $table->json('raw_data')->nullable();
            $table->unsignedBigInteger('shopify_product_id')->nullable();
            $table->enum('status', ['pending', 'processing', 'success', 'updated', 'failed'])
                  ->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['upload_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_imports');
    }
};
