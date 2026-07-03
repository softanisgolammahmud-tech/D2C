<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Catalog;

use App\Enums\ProductStatus;
use App\Http\Requests\AppFormRequest;
use App\Support\MerchantContext;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product !== null && $this->user()?->can('update', $product);
    }

    public function rules(): array
    {
        $merchantId = MerchantContext::id($this);
        $productId = $this->route('product')?->id;

        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'title_bn' => ['nullable', 'string', 'max:255'],
            'slug' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('products', 'slug')
                    ->where('merchant_id', $merchantId)
                    ->ignore($productId),
            ],
            'description' => ['nullable', 'string'],
            'description_bn' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::enum(ProductStatus::class)],
            'price_minor' => ['sometimes', 'integer', 'min:0'],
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
            'variants.*.price_minor' => ['required_with:variants', 'integer', 'min:0'],
            'variants.*.stock_qty' => ['nullable', 'integer', 'min:0'],
            'images' => ['nullable', 'array'],
            'images.*.path' => ['required_with:images', 'string', 'max:500'],
        ];
    }
}
