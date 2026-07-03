<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('courier_provider', 50);
            $table->string('tracking_code')->nullable();
            $table->string('status', 30)->default('pending');
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index(['merchant_id', 'status', 'created_at']);
            $table->unique(['courier_provider', 'tracking_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
