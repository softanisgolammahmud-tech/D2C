<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Domain\Platform\Models\Plan;
use App\Http\Requests\AppFormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        $plan = $this->route('plan');

        if (! $plan instanceof Plan) {
            return false;
        }

        return $this->user()?->can('update', $plan) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Plan $plan */
        $plan = $this->route('plan');

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => [
                'sometimes', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('plans', 'slug')->ignore($plan->id),
            ],
            'price_minor' => ['sometimes', 'integer', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'interval' => ['sometimes', 'string', Rule::in(['monthly', 'yearly'])],
            'features' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
