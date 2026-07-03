<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Integration;

use App\Domain\Integration\Models\MerchantIntegration;
use App\Http\Requests\AppFormRequest;

class UpsertPixelIntegrationRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        $integration = $this->route('pixel_integration');

        if ($integration instanceof MerchantIntegration) {
            return $this->user()?->can('update', $integration) ?? false;
        }

        return $this->user()?->can('create', MerchantIntegration::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'pixel_id' => ['nullable', 'string', 'max:50'],
            'access_token' => ['nullable', 'string', 'max:500'],
            'is_enabled' => ['nullable', 'boolean'],
        ];
    }
}
