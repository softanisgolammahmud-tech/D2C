<?php

declare(strict_types=1);

namespace App\Domain\Integration\Actions;

use App\Domain\Integration\Models\MerchantIntegration;
use App\Enums\IntegrationType;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;

class UpsertPixelIntegrationAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(int $merchantId, array $data): MerchantIntegration
    {
        $integration = MerchantIntegration::query()->firstOrNew([
            'merchant_id' => $merchantId,
            'type' => IntegrationType::Pixel,
        ]);

        $config = $integration->config ?? [];

        if (array_key_exists('pixel_id', $data)) {
            $config['pixel_id'] = Arr::get($data, 'pixel_id');
        }

        if (array_key_exists('access_token', $data) && Arr::get($data, 'access_token') !== '') {
            $config['access_token'] = Crypt::encryptString((string) Arr::get($data, 'access_token'));
        }

        $integration->config = $config;
        $integration->is_enabled = (bool) Arr::get($data, 'is_enabled', $integration->is_enabled ?? false);
        $integration->save();

        return $integration->fresh();
    }
}
