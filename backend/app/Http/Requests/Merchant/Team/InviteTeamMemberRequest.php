<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Team;

use App\Enums\MerchantTeamRole;
use App\Http\Requests\AppFormRequest;
use Illuminate\Validation\Rule;

class InviteTeamMemberRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMerchantUser() ?? false;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'role' => ['nullable', Rule::enum(MerchantTeamRole::class)],
        ];
    }
}
