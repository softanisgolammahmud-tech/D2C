<?php

declare(strict_types=1);

namespace App\Domain\Order\Actions;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Coupon\Services\CouponValidator;
use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Models\Customer;
use App\Domain\Order\Models\Order;
use App\Domain\Shipping\Services\ShippingFeeResolver;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Jobs\SendOrderConfirmationNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateCodOrderAction
{
    public function __construct(
        private readonly ShippingFeeResolver $shippingFeeResolver,
        private readonly CouponValidator $couponValidator,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(
        Store $store,
        array $payload,
        PaymentMethod $paymentMethod = PaymentMethod::Cod,
        OrderSource $source = OrderSource::LandingCod,
    ): Order {
        $items = Arr::get($payload, 'items', []);
        /** @var list<array<string, mixed>> $items */
        $productIds = collect($items)->pluck('product_id')->map(fn (mixed $id): int => (int) $id)->all();

        $products = Product::query()
            ->where('merchant_id', $store->merchant_id)
            ->where('status', 'active')
            ->whereIn('id', $productIds)
            ->with('variants')
            ->get()
            ->keyBy('id');

        if (count($productIds) !== $products->count()) {
            throw new HttpException(422, 'One or more products are invalid.');
        }

        $computedItems = [];
        $subtotal = 0;

        foreach ($items as $item) {
            $product = $products->get((int) $item['product_id']);
            if ($product === null) {
                throw new HttpException(422, 'Invalid product selected.');
            }

            $quantity = max(1, (int) $item['quantity']);
            $variant = $this->resolveVariant($product, Arr::get($item, 'variant_id'));
            $unitPrice = $variant !== null ? $variant->price_minor : $product->price_minor;
            $lineTotal = $unitPrice * $quantity;
            $subtotal += $lineTotal;

            $computedItems[] = [
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'title' => $product->title,
                'variant_title' => $variant?->title,
                'quantity' => $quantity,
                'unit_price_minor' => $unitPrice,
                'line_total_minor' => $lineTotal,
            ];
        }

        $district = Arr::get($payload, 'customer.city');
        $hasZones = $this->shippingFeeResolver->hasZones($store->merchant_id);
        $shippingMinor = $this->shippingFeeResolver->resolve($store->merchant_id, is_string($district) ? $district : null);

        if ($hasZones && array_key_exists('shipping_minor', $payload)) {
            $clientShipping = (int) Arr::get($payload, 'shipping_minor');
            if ($clientShipping !== $shippingMinor) {
                throw new HttpException(422, 'Shipping fee does not match configured zones.');
            }
        } elseif (! $hasZones) {
            $shippingMinor = (int) Arr::get($payload, 'shipping_minor', 0);
        }

        $coupon = null;
        $discountMinor = 0;
        $couponCode = Arr::get($payload, 'coupon_code');

        if (is_string($couponCode) && trim($couponCode) !== '') {
            $couponResult = $this->couponValidator->validateAndCalculate(
                $store->merchant_id,
                $couponCode,
                $subtotal,
            );
            $coupon = $couponResult['coupon'];
            $discountMinor = $couponResult['discount_minor'];
        } elseif (array_key_exists('discount_minor', $payload)) {
            $clientDiscount = (int) Arr::get($payload, 'discount_minor');
            if ($clientDiscount > 0) {
                throw new HttpException(422, 'Discount must be applied via a valid coupon code.');
            }
        }

        $totalMinor = max(0, $subtotal + $shippingMinor - $discountMinor);

        return DB::transaction(function () use (
            $store,
            $payload,
            $computedItems,
            $subtotal,
            $shippingMinor,
            $discountMinor,
            $totalMinor,
            $paymentMethod,
            $source,
            $coupon
        ): Order {
            $customer = Customer::query()->create([
                'merchant_id' => $store->merchant_id,
                'name' => Arr::get($payload, 'customer.name'),
                'phone' => Arr::get($payload, 'customer.phone'),
                'email' => Arr::get($payload, 'customer.email'),
                'address_line' => Arr::get($payload, 'customer.address_line'),
                'area' => Arr::get($payload, 'customer.area'),
                'city' => Arr::get($payload, 'customer.city'),
                'country' => Arr::get($payload, 'customer.country', 'BD'),
            ]);

            $order = Order::query()->create([
                'merchant_id' => $store->merchant_id,
                'store_id' => $store->id,
                'customer_id' => $customer->id,
                'coupon_id' => $coupon?->id,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Unpaid,
                'payment_method' => $paymentMethod,
                'source' => $source,
                'subtotal_minor' => $subtotal,
                'shipping_minor' => $shippingMinor,
                'discount_minor' => $discountMinor,
                'total_minor' => $totalMinor,
                'currency' => 'BDT',
                'notes' => Arr::get($payload, 'notes'),
                'attribution_snapshot' => Arr::get($payload, 'attribution_snapshot', []),
            ]);

            $order->items()->createMany($computedItems);

            if ($coupon !== null) {
                $coupon->increment('used_count');
            }

            SendOrderConfirmationNotification::dispatch($order->id, $store->merchant_id);

            return $order->load(['customer', 'items']);
        });
    }

    private function resolveVariant(Product $product, mixed $variantId): ?ProductVariant
    {
        if ($variantId === null) {
            return $product->defaultVariant();
        }

        /** @var ProductVariant|null $variant */
        $variant = $product->variants->firstWhere('id', (int) $variantId);

        return $variant;
    }
}
