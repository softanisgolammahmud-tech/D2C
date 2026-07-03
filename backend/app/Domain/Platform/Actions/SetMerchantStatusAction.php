<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Merchant\Models\Merchant;
use App\Enums\MerchantStatus;

class SetMerchantStatusAction
{
    public function execute(Merchant $merchant, MerchantStatus $status): Merchant
    {
        $merchant->forceFill(['status' => $status])->save();

        return $merchant->refresh();
    }
}
