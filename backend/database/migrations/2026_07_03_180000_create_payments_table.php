<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30);
            $table->string('method', 30);
            $table->string('status', 30)->default('pending');
            $table->unsignedBigInteger('amount_minor')->default(0);
            $table->char('currency', 3)->default('BDT');
            $table->string('transaction_id')->nullable();
            $table->string('reference')->nullable();
            $table->string('idempotency_key')->nullable()->unique();
            $table->json('gateway_payload')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['merchant_id', 'status', 'created_at']);
            $table->index(['provider', 'transaction_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
