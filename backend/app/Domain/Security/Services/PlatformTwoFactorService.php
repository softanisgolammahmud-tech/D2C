<?php

declare(strict_types=1);

namespace App\Domain\Security\Services;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class PlatformTwoFactorService
{
    public function __construct(
        private readonly Google2FA $google2fa,
    ) {
    }

    public function isEnabled(User $user): bool
    {
        return $user->two_factor_confirmed_at !== null && $user->two_factor_secret !== null;
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    public function getOtpAuthUrl(User $user, string $secret): string
    {
        return $this->google2fa->getQRCodeUrl(
            config('app.name', 'D2C Platform'),
            $user->email,
            $secret,
        );
    }

    public function verifyCode(User $user, string $code): bool
    {
        $secret = $this->decryptSecret($user);

        if ($secret === null) {
            return false;
        }

        return $this->google2fa->verifyKey($secret, $code);
    }

    public function storePendingSecret(User $user, string $secret): void
    {
        $user->forceFill([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    public function confirm(User $user): void
    {
        $recoveryCodes = collect(range(1, 8))
            ->map(fn (): string => Str::upper(Str::random(10)))
            ->all();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => Crypt::encryptString((string) json_encode($recoveryCodes, JSON_THROW_ON_ERROR)),
        ])->save();
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    private function decryptSecret(User $user): ?string
    {
        if ($user->two_factor_secret === null) {
            return null;
        }

        try {
            return Crypt::decryptString($user->two_factor_secret);
        } catch (\Throwable) {
            return null;
        }
    }
}
