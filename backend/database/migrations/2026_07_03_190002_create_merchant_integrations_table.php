<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('merchant_integrations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50);
            $table->json('config');
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();

            $table->unique(['merchant_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_integrations');
    }
};
