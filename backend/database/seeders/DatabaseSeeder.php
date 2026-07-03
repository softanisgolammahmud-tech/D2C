<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Merchant\Models\StoreDomain;
use App\Domain\Platform\Models\Plan;
use App\Domain\Platform\Models\Subscription;
use App\Enums\MerchantStatus;
use App\Enums\StoreStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $plan = Plan::query()->firstOrCreate(
            ['slug' => 'starter'],
            [
                'name' => 'Starter',
                'price_minor' => 0,
                'currency' => 'BDT',
                'interval' => 'monthly',
                'features' => ['stores' => 1, 'templates' => 20],
                'is_active' => true,
            ]
        );

        Role::findOrCreate('platform_owner', 'web');
        Role::findOrCreate('merchant_owner', 'web');

        $platformOwner = User::query()->updateOrCreate(
            ['email' => 'owner@d2c.local'],
            [
                'name' => 'Platform Owner',
                'password' => Hash::make('password'),
                'user_type' => UserType::Platform,
                'email_verified_at' => now(),
            ]
        );
        $platformOwner->assignRole('platform_owner');

        $merchantOwner = User::query()->updateOrCreate(
            ['email' => 'merchant@demo.local'],
            [
                'name' => 'Demo Merchant',
                'password' => Hash::make('password'),
                'user_type' => UserType::Merchant,
                'email_verified_at' => now(),
            ]
        );
        $merchantOwner->assignRole('merchant_owner');

        $merchant = Merchant::query()->firstOrCreate(
            ['slug' => 'demo-merchant'],
            [
                'name' => 'Demo Merchant',
                'email' => 'merchant@demo.local',
                'status' => MerchantStatus::Active,
                'onboarded_at' => now(),
            ]
        );

        $merchant->users()->syncWithoutDetaching([
            $merchantOwner->id => ['is_owner' => true],
        ]);

        Subscription::query()->firstOrCreate(
            ['merchant_id' => $merchant->id, 'plan_id' => $plan->id],
            ['status' => 'active', 'starts_at' => now()]
        );

        $store = Store::query()->firstOrCreate(
            ['merchant_id' => $merchant->id, 'slug' => 'demo-store'],
            [
                'name' => 'Demo Store',
                'status' => StoreStatus::Active,
                'branding' => ['primaryColor' => '#ef4444'],
            ]
        );

        StoreDomain::query()->firstOrCreate(
            ['domain' => 'demo-store.localhost'],
            ['store_id' => $store->id, 'is_primary' => true, 'is_verified' => true]
        );

        $this->call(CatalogSeeder::class);
        $this->call(OrderSeeder::class);
        $this->call(TemplateSeeder::class);
        $this->call(FunnelSeeder::class);
    }
}
