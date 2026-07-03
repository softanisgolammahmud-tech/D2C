<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Merchant\AnalyticsController;
use App\Http\Controllers\Api\V1\Merchant\AuthController as MerchantAuthController;
use App\Http\Controllers\Api\V1\Merchant\Catalog\CategoryController;
use App\Http\Controllers\Api\V1\Merchant\Catalog\ProductController as MerchantProductController;
use App\Http\Controllers\Api\V1\Merchant\Coupon\CouponController;
use App\Http\Controllers\Api\V1\Merchant\CustomerController as MerchantCustomerController;
use App\Http\Controllers\Api\V1\Merchant\DashboardController;
use App\Http\Controllers\Api\V1\Merchant\Funnel\FunnelPageController;
use App\Http\Controllers\Api\V1\Merchant\Funnel\PageTemplateController;
use App\Http\Controllers\Api\V1\Merchant\Integration\PixelIntegrationController;
use App\Http\Controllers\Api\V1\Merchant\OrderController as MerchantOrderController;
use App\Http\Controllers\Api\V1\Merchant\PaymentController as MerchantPaymentController;
use App\Http\Controllers\Api\V1\Merchant\Shipping\ShippingZoneController;
use App\Http\Controllers\Api\V1\Merchant\TeamController;
use App\Http\Controllers\Api\V1\Platform\AuthController as PlatformAuthController;
use App\Http\Controllers\Api\V1\Platform\MerchantController as PlatformMerchantController;
use App\Http\Controllers\Api\V1\Platform\MfaController as PlatformMfaController;
use App\Http\Controllers\Api\V1\Platform\PageTemplateController as PlatformPageTemplateController;
use App\Http\Controllers\Api\V1\Platform\PlanController as PlatformPlanController;
use App\Http\Controllers\Api\V1\Store\CheckoutController as StoreCheckoutController;
use App\Http\Controllers\Api\V1\Store\OrderController as StoreOrderController;
use App\Http\Controllers\Api\V1\Store\PageController as StorePageController;
use App\Http\Controllers\Api\V1\Store\ProductController as StoreProductController;
use App\Http\Controllers\Api\V1\Store\StoreEventController;
use App\Http\Controllers\Api\V1\Store\StorefrontController;
use App\Http\Controllers\Api\V1\Webhooks\CourierWebhookController;
use App\Http\Controllers\Api\V1\Webhooks\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'success' => true,
        'message' => 'D2C API is running',
        'timestamp' => now()->toIso8601String(),
    ]));

    Route::prefix('platform')->group(function (): void {
        Route::post('/auth/login', [PlatformAuthController::class, 'login'])
            ->middleware('throttle:auth.login');

        Route::post('/auth/mfa/verify', [PlatformMfaController::class, 'verify'])
            ->middleware('throttle:auth.login');

        Route::middleware(['auth:sanctum', 'platform'])->group(function (): void {
            Route::get('/auth/me', [PlatformAuthController::class, 'me']);
            Route::post('/auth/logout', [PlatformAuthController::class, 'logout']);
            Route::post('/auth/mfa/enable', [PlatformMfaController::class, 'enable']);
            Route::post('/auth/mfa/confirm', [PlatformMfaController::class, 'confirm']);
            Route::post('/auth/mfa/disable', [PlatformMfaController::class, 'disable']);

            Route::get('/merchants', [PlatformMerchantController::class, 'index']);
            Route::post('/merchants', [PlatformMerchantController::class, 'store']);
            Route::get('/merchants/{merchant}', [PlatformMerchantController::class, 'show']);
            Route::patch('/merchants/{merchant}/suspend', [PlatformMerchantController::class, 'suspend']);
            Route::patch('/merchants/{merchant}/activate', [PlatformMerchantController::class, 'activate']);

            Route::get('/plans', [PlatformPlanController::class, 'index']);
            Route::post('/plans', [PlatformPlanController::class, 'store']);
            Route::patch('/plans/{plan}', [PlatformPlanController::class, 'update']);

            Route::get('/templates', [PlatformPageTemplateController::class, 'index']);
            Route::post('/templates', [PlatformPageTemplateController::class, 'store']);
            Route::patch('/templates/{template}', [PlatformPageTemplateController::class, 'update']);
            Route::patch('/templates/{template}/enable', [PlatformPageTemplateController::class, 'enable']);
            Route::patch('/templates/{template}/disable', [PlatformPageTemplateController::class, 'disable']);
        });
    });

    Route::prefix('merchant')->group(function (): void {
        Route::post('/auth/login', [MerchantAuthController::class, 'login'])
            ->middleware('throttle:auth.login');
        Route::post('/team/accept', [TeamController::class, 'accept']);

        Route::middleware(['auth:sanctum', 'merchant.context'])->group(function (): void {
            Route::get('/auth/me', [MerchantAuthController::class, 'me']);
            Route::post('/auth/logout', [MerchantAuthController::class, 'logout']);

            Route::apiResource('products', MerchantProductController::class);
            Route::post('products/{product}/images', [MerchantProductController::class, 'uploadImage']);
            Route::patch('products/{product}/variants/{variant}/stock', [MerchantProductController::class, 'adjustStock']);
            Route::apiResource('categories', CategoryController::class);
            Route::get('orders', [MerchantOrderController::class, 'index']);
            Route::get('orders/{order}', [MerchantOrderController::class, 'show']);
            Route::patch('orders/{order}/status', [MerchantOrderController::class, 'updateStatus']);
            Route::get('customers', [MerchantCustomerController::class, 'index']);
            Route::get('customers/{customer}', [MerchantCustomerController::class, 'show']);
            Route::get('payments', [MerchantPaymentController::class, 'index']);
            Route::patch('payments/{payment}/verify', [MerchantPaymentController::class, 'verify']);
            Route::patch('payments/{payment}/reject', [MerchantPaymentController::class, 'reject']);
            Route::get('funnel-templates', [PageTemplateController::class, 'index']);
            Route::apiResource('funnel-pages', FunnelPageController::class);
            Route::post('funnel-pages/{funnel_page}/publish', [FunnelPageController::class, 'publish']);
            Route::get('dashboard', [DashboardController::class, 'index']);
            Route::apiResource('coupons', CouponController::class);
            Route::get('analytics/summary', [AnalyticsController::class, 'summary']);
            Route::get('integrations/pixel', [PixelIntegrationController::class, 'show']);
            Route::post('integrations/pixel', [PixelIntegrationController::class, 'store']);
            Route::put('integrations/pixel', [PixelIntegrationController::class, 'update']);
            Route::patch('integrations/pixel', [PixelIntegrationController::class, 'update']);
            Route::delete('integrations/pixel', [PixelIntegrationController::class, 'destroy']);
            Route::apiResource('shipping/zones', ShippingZoneController::class)->parameters(['zones' => 'shipping_zone']);
            Route::get('team', [TeamController::class, 'index']);
            Route::post('team', [TeamController::class, 'invite']);
            Route::delete('team/invites/{invite}', [TeamController::class, 'revokeInvite']);
            Route::delete('team/members/{userId}', [TeamController::class, 'removeMember']);
        });
    });

    Route::prefix('store')->middleware('store.domain')->group(function (): void {
        Route::get('/bootstrap', [StorefrontController::class, 'bootstrap']);
        Route::get('/products', [StoreProductController::class, 'index']);
        Route::get('/products/{slug}', [StoreProductController::class, 'show']);
        Route::get('/pages/{slug}', [StorePageController::class, 'show']);
        Route::post('/orders/cod', [StoreOrderController::class, 'storeCod'])
            ->middleware('throttle:store.cod');
        Route::post('/checkout', [StoreCheckoutController::class, 'store'])
            ->middleware('throttle:store.cod');
        Route::post('/events', [StoreEventController::class, 'store']);
    });

    // Webhooks: no session auth — verified by provider signatures inside the handlers.
    Route::prefix('webhooks')->group(function (): void {
        Route::post('/payments/{provider}', [PaymentWebhookController::class, 'handle']);
        Route::post('/couriers/{provider}', [CourierWebhookController::class, 'handle']);
    });
});
