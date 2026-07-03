<?php

declare(strict_types=1);

namespace App\Http\Requests\Platform;

use App\Http\Requests\AppFormRequest;

class VerifyMfaRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mfa_token' => ['required', 'string'],
            'code' => ['required', 'string', 'digits:6'],
        ];
    }
}
