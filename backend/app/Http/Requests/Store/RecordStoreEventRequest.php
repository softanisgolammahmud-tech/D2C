<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use App\Enums\StoreEventType;
use App\Http\Requests\AppFormRequest;
use Illuminate\Validation\Rule;

class RecordStoreEventRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', Rule::enum(StoreEventType::class)],
            'session_id' => ['required', 'string', 'max:100'],
            'page_slug' => ['nullable', 'string', 'max:255'],
            'product_id' => ['nullable', 'integer', 'min:1'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
