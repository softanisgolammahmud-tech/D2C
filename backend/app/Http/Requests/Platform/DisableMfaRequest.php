<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Http\Requests\AppFormRequest;

class DisableMfaRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'size:6'],
        ];
    }
}
