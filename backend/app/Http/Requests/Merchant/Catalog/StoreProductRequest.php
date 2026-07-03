<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Catalog;

use App\Domain\Catalog\Models\Product;
use App\Enums\ProductStatus;
use App\Http\Requests\AppFormRequest;
use App\Support\MerchantContext;
use Illuminate\Validation\Rule;

class StoreProductRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Product::class) ?? false;
    }

    public function rules(): array
    {
        $merchantId = MerchantContext::id($this);

        return [
            'title' => ['required', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255',
                Rule::unique('products', 'slug')->where('merchant_id', $merchantId),
            ],
            'description' => ['nullable', 'string'],
            'description_bn' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
            'price_minor' => ['required', 'integer', 'min:0'],
            'compare_at_price_minor' => ['nullable', 'integer', 'min:0'],
            'sku' => ['nullable', 'string', 'max:100'],
            'track_inventory' => ['nullable', 'boolean'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => [
                'integer',
                Rule::exists('categories', 'id')->where('merchant_id', $merchantId),
            ],
            'variants' => ['nullable', 'array'],
            'variants.*.title' => ['required_with:variants', 'string', 'max:255'],
            'variants.*.sku' => ['nullable', 'string', 'max:100'],
            'variants.*.price_minor' => ['required_with:variants', 'integer', 'min:0'],
            'variants.*.compare_at_price_minor' => ['nullable', 'integer', 'min:0'],
            'variants.*.stock_qty' => ['nullable', 'integer', 'min:0'],
            'variants.*.options' => ['nullable', 'array'],
            'variants.*.is_default' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array'],
            'images.*.path' => ['required_with:images', 'string', 'max:500'],
            'images.*.alt_text' => ['nullable', 'string', 'max:255'],
            'images.*.is_primary' => ['nullable', 'boolean'],
        ];
    }
}
