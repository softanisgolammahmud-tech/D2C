<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Platform\Models\Subscription;
use App\Enums\MerchantStatus;
use App\Enums\StoreStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Provision a merchant account: merchant record, owner user,
 * subscription on the selected plan, and a default store
 * (optionally with a verified domain).
 */
class CreateMerchantAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Merchant
    {
        return DB::transaction(function () use ($data): Merchant {
            $merchant = Merchant::query()->create([
                'name' => $data['name'],
                'slug' => $this->uniqueSlug((string) ($data['slug'] ?? Str::slug((string) $data['name']))),
                'email' => $data['email'] ?? $data['owner_email'],
                'phone' => $data['phone'] ?? null,
                'status' => MerchantStatus::Active,
                'onboarded_at' => now(),
            ]);

            $owner = User::query()->create([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => Hash::make((string) $data['owner_password']),
                'user_type' => UserType::Merchant,
            ]);
            Role::findOrCreate('merchant_owner', 'web');
            $owner->assignRole('merchant_owner');

            $merchant->users()->attach($owner->id, ['is_owner' => true]);

            Subscription::query()->create([
                'merchant_id' => $merchant->id,
                'plan_id' => $data['plan_id'],
                'status' => 'active',
                'starts_at' => now(),
            ]);

            $storeName = (string) ($data['store_name'] ?? $data['name']);
            $store = Store::query()->create([
                'merchant_id' => $merchant->id,
                'name' => $storeName,
                'slug' => Str::slug($storeName),
                'status' => StoreStatus::Active,
            ]);

            if (! empty($data['domain'])) {
                $store->domains()->create([
                    'domain' => mb_strtolower((string) $data['domain']),
                    'is_primary' => true,
                    'is_verified' => true,
                ]);
            }

            return $merchant->load(['stores.domains', 'activeSubscription.plan', 'users']);
        });
    }

    private function uniqueSlug(string $base): string
    {
        $base = $base !== '' ? $base : 'merchant';
        $slug = $base;
        $suffix = 2;

        while (Merchant::query()->withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
