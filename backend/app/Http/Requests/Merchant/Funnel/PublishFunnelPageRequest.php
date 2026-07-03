<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Funnel;

use App\Domain\Funnel\Models\FunnelPage;
use App\Http\Requests\AppFormRequest;

class PublishFunnelPageRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        $page = $this->route('funnel_page');

        if (! $page instanceof FunnelPage) {
            return false;
        }

        return $this->user()?->can('publish', $page) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
