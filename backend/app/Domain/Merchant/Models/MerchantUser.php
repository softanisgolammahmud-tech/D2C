<?php

declare(strict_types=1);

namespace App\Domain\Merchant\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property bool $is_owner
 * @property string|null $role
 */
class MerchantUser extends Pivot
{
    protected $table = 'merchant_user';

    protected function casts(): array
    {
        return [
            'is_owner' => 'boolean',
        ];
    }
}
