<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Catalog;

use App\Domain\Catalog\Models\Category;
use App\Http\Requests\AppFormRequest;
use App\Support\MerchantContext;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Category::class) ?? false;
    }

    public function rules(): array
    {
        $merchantId = MerchantContext::id($this);

        return [
            'name' => ['required', 'string', 'max:255'],
            'name_bn' => ['nullable', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255',
                Rule::unique('categories', 'slug')->where('merchant_id', $merchantId),
            ],
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->where('merchant_id', $merchantId),
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
