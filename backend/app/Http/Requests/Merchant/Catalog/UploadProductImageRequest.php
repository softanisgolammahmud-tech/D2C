<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Catalog;

use App\Http\Requests\AppFormRequest;

class UploadProductImageRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product !== null && $this->user()?->can('update', $product);
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'max:5120'],
            'is_primary' => ['nullable', 'boolean'],
        ];
    }
}
