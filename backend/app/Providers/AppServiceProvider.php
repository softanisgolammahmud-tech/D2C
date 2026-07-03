<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Coupon\Models\Coupon;
use App\Domain\Funnel\Models\FunnelPage;
use App\Domain\Funnel\Models\PageTemplate;
use App\Domain\Integration\Models\MerchantIntegration;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Models\Customer;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Domain\Platform\Models\Plan;
use App\Domain\Shipping\Models\ShippingZone;
use App\Domain\Team\Models\TeamInvite;
use App\Policies\CategoryPolicy;
use App\Policies\CouponPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\FunnelPagePolicy;
use App\Policies\MerchantIntegrationPolicy;
use App\Policies\MerchantPolicy;
use App\Policies\OrderPolicy;
use App\Policies\PageTemplatePolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PlanPolicy;
use App\Policies\ProductPolicy;
use App\Policies\ShippingZonePolicy;
use App\Policies\TeamPolicy;
use App\Support\TenantResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('auth.login', function (Request $request): Limit {
            return Limit::perMinute(10)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('store.cod', function (Request $request): Limit {
            $store = $request->attributes->get('store');
            $storeId = $store instanceof Store ? (string) $store->id : 'unknown-store';

            return Limit::perMinute(20)->by($storeId.'|'.$request->ip());
        });

        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Coupon::class, CouponPolicy::class);
        Gate::policy(ShippingZone::class, ShippingZonePolicy::class);
        Gate::policy(MerchantIntegration::class, MerchantIntegrationPolicy::class);
        Gate::policy(TeamInvite::class, TeamPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(FunnelPage::class, FunnelPagePolicy::class);
        Gate::policy(Merchant::class, MerchantPolicy::class);
        Gate::policy(Plan::class, PlanPolicy::class);
        Gate::policy(PageTemplate::class, PageTemplatePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);

        Route::bind('product', function (string $value): Product {
            return Product::query()
                ->where('merchant_id', TenantResolver::merchantId(request()))
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('category', function (string $value): Category {
            return Category::query()
                ->where('merchant_id', TenantResolver::merchantId(request()))
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('variant', function (string $value, $route): ProductVariant {
            /** @var Product $product */
            $product = $route->parameter('product');

            return ProductVariant::query()
                ->where('product_id', $product->id)
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('order', function (string $value): Order {
            return Order::query()
                ->where('merchant_id', TenantResolver::merchantId(request()))
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('funnel_page', function (string $value): FunnelPage {
            return FunnelPage::query()
                ->where('merchant_id', TenantResolver::merchantId(request()))
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('customer', function (string $value): Customer {
            return Customer::query()
                ->where('merchant_id', TenantResolver::merchantId(request()))
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('payment', function (string $value): Payment {
            return Payment::query()
                ->where('merchant_id', TenantResolver::merchantId(request()))
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('coupon', function (string $value): Coupon {
            return Coupon::query()
                ->where('merchant_id', TenantResolver::merchantId(request()))
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('shipping_zone', function (string $value): ShippingZone {
            return ShippingZone::query()
                ->where('merchant_id', TenantResolver::merchantId(request()))
                ->whereKey($value)
                ->firstOrFail();
        });

        Route::bind('invite', function (string $value): TeamInvite {
            return TeamInvite::query()
                ->where('merchant_id', TenantResolver::merchantId(request()))
                ->whereKey($value)
                ->firstOrFail();
        });
    }
}
