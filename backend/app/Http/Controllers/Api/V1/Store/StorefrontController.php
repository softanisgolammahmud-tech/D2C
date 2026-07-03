<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Store;

use App\Domain\Integration\Repositories\MerchantIntegrationRepository;
use App\Domain\Payment\Gateways\SslcommerzGateway;
use App\Enums\IntegrationType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\StoreResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly SslcommerzGateway $sslcommerzGateway,
        private readonly MerchantIntegrationRepository $integrationRepository,
    ) {
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $store = $request->attributes->get('store');

        $paymentMethods = [PaymentMethod::Cod->value, PaymentMethod::BkashManual->value];

        if ($this->sslcommerzGateway->isConfigured()) {
            $paymentMethods[] = PaymentMethod::SslCommerz->value;
        }

        $pixelIntegration = $this->integrationRepository->findForMerchant(
            $store->merchant_id,
            IntegrationType::Pixel,
        );

        $pixel = null;
        if ($pixelIntegration !== null && $pixelIntegration->is_enabled) {
            $pixelId = $pixelIntegration->config['pixel_id'] ?? null;
            if (is_string($pixelId) && $pixelId !== '') {
                $pixel = ['pixel_id' => $pixelId];
            }
        }

        return ApiResponse::success([
            'store' => new StoreResource($store->load('merchant', 'domains')),
            'payment_methods' => $paymentMethods,
            'pixel' => $pixel,
        ]);
    }
}
