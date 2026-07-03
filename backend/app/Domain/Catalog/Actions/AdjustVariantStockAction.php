<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Catalog\Repositories\ProductRepository;
use InvalidArgumentException;

class AdjustVariantStockAction
{
    public function __construct(
        private readonly ProductRepository $productRepository,
    ) {
    }

    public function execute(int $merchantId, int $productId, int $variantId, int $stockQty): ProductVariant
    {
        if ($stockQty < 0) {
            throw new InvalidArgumentException('Stock quantity cannot be negative.');
        }

        $product = $this->productRepository->findForMerchant($merchantId, $productId);

        $variant = $product->variants()->whereKey($variantId)->firstOrFail();
        $variant->update(['stock_qty' => $stockQty]);

        /** @var ProductVariant $fresh */
        $fresh = $variant->fresh();

        return $fresh;
    }
}
