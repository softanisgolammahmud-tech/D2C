<?php

declare(strict_types=1);

namespace App\Domain\Integration\Repositories;

use App\Domain\Integration\Models\MerchantIntegration;
use App\Enums\IntegrationType;

class MerchantIntegrationRepository
{
    public function findForMerchant(int $merchantId, IntegrationType $type): ?MerchantIntegration
    {
        return MerchantIntegration::query()
            ->where('merchant_id', $merchantId)
            ->where('type', $type)
            ->first();
    }
}
