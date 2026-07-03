<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Domain\Merchant\Models\Merchant;
use App\Http\Requests\AppFormRequest;
use Illuminate\Validation\Rule;

class StoreMerchantRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Merchant::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('merchants', 'slug')],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'owner_password' => ['required', 'string', 'min:8'],
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'store_name' => ['nullable', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255', Rule::unique('store_domains', 'domain')],
        ];
    }
}
