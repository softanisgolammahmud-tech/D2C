<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Http\Requests\AppFormRequest;

class LoginRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }
}
