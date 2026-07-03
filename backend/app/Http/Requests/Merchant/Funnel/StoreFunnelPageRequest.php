<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Funnel;

use App\Domain\Funnel\Models\FunnelPage;
use App\Http\Requests\AppFormRequest;
use App\Support\MerchantContext;
use Illuminate\Validation\Rule;

class StoreFunnelPageRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', FunnelPage::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $merchantId = MerchantContext::id($this);

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'store_id' => [
                'nullable', 'integer',
                Rule::exists('stores', 'id')->where('merchant_id', $merchantId),
            ],
            'template_key' => [
                'nullable', 'string', 'max:100',
                Rule::exists('page_templates', 'key')->where('is_active', true),
            ],
        ];
    }
}
