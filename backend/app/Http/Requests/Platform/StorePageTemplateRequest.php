<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Domain\Funnel\Models\PageTemplate;
use App\Http\Requests\AppFormRequest;
use App\Rules\ValidPageSchema;
use Illuminate\Validation\Rule;

class StorePageTemplateRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', PageTemplate::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/', Rule::unique('page_templates', 'key')],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['sometimes', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'schema' => ['required', 'array', new ValidPageSchema()],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
