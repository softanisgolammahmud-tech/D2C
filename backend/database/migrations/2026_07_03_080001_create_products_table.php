<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('title_bn')->nullable();
            $table->string('slug');
            $table->text('description')->nullable();
            $table->text('description_bn')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedBigInteger('price_minor')->default(0);
            $table->unsignedBigInteger('compare_at_price_minor')->nullable();
            $table->string('sku')->nullable();
            $table->boolean('track_inventory')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['merchant_id', 'slug']);
            $table->index(['merchant_id', 'status']);
            $table->index(['merchant_id', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
