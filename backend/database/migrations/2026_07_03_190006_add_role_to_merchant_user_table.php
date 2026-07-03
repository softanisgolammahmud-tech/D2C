<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('merchant_user', function (Blueprint $table): void {
            $table->string('role', 30)->default('merchant_staff')->after('is_owner');
        });

        DB::table('merchant_user')
            ->where('is_owner', true)
            ->update(['role' => 'merchant_owner']);
    }

    public function down(): void
    {
        Schema::table('merchant_user', function (Blueprint $table): void {
            $table->dropColumn('role');
        });
    }
};
