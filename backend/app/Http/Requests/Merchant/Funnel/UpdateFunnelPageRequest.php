<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Funnel;

use App\Domain\Funnel\Models\FunnelPage;
use App\Enums\PageStatus;
use App\Http\Requests\AppFormRequest;
use App\Rules\ValidPageSchema;
use Illuminate\Validation\Rule;

class UpdateFunnelPageRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        $page = $this->route('funnel_page');

        if (! $page instanceof FunnelPage) {
            return false;
        }

        return $this->user()?->can('update', $page) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var FunnelPage $page */
        $page = $this->route('funnel_page');

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => [
                'sometimes', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('funnel_pages', 'slug')
                    ->where('store_id', $page->store_id)
                    ->ignore($page->id),
            ],
            'status' => ['sometimes', Rule::in([PageStatus::Archived->value, PageStatus::Draft->value])],
            'schema' => ['sometimes', 'array', new ValidPageSchema()],
        ];
    }
}
