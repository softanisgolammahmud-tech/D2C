<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Catalog;

use App\Http\Requests\AppFormRequest;

class AdjustVariantStockRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product !== null && $this->user()?->can('update', $product);
    }

    public function rules(): array
    {
        return [
            'stock_qty' => ['required', 'integer', 'min:0'],
        ];
    }
}
