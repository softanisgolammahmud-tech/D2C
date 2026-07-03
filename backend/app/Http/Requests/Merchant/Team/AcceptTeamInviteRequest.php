<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Team;

use App\Http\Requests\AppFormRequest;

class AcceptTeamInviteRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ];
    }
}
