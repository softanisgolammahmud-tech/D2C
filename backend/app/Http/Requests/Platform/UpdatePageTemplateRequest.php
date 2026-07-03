<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Domain\Funnel\Models\PageTemplate;
use App\Http\Requests\AppFormRequest;
use App\Rules\ValidPageSchema;
use Illuminate\Validation\Rule;

class UpdatePageTemplateRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');

        if (! $template instanceof PageTemplate) {
            return false;
        }

        return $this->user()?->can('update', $template) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var PageTemplate $template */
        $template = $this->route('template');

        return [
            'key' => [
                'sometimes', 'string', 'max:100', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('page_templates', 'key')->ignore($template->id),
            ],
            'name' => ['sometimes', 'string', 'max:255'],
            'category' => ['sometimes', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'schema' => ['sometimes', 'array', new ValidPageSchema()],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
