<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Catalog;

use App\Http\Requests\AppFormRequest;
use App\Support\MerchantContext;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category !== null && $this->user()?->can('update', $category);
    }

    public function rules(): array
    {
        $merchantId = MerchantContext::id($this);
        $categoryId = $this->route('category')?->id;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'name_bn' => ['nullable', 'string', 'max:255'],
            'slug' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('categories', 'slug')
                    ->where('merchant_id', $merchantId)
                    ->ignore($categoryId),
            ],
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->where('merchant_id', $merchantId),
            ],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
