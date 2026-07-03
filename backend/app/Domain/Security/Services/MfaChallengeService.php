<?php

declare(strict_types=1);

namespace App\Domain\Security\Services;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;

class MfaChallengeService
{
    private const TTL_MINUTES = 5;

    public function create(User $user): string
    {
        return Crypt::encryptString((string) json_encode([
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->timestamp,
        ], JSON_THROW_ON_ERROR));
    }

    public function resolveUser(string $token): ?User
    {
        try {
            /** @var array{user_id?: int, expires_at?: int} $payload */
            $payload = json_decode(Crypt::decryptString($token), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        if (($payload['expires_at'] ?? 0) < now()->timestamp) {
            return null;
        }

        $userId = $payload['user_id'] ?? null;

        if ($userId === null) {
            return null;
        }

        return User::query()
            ->whereKey($userId)
            ->where('user_type', 'platform')
            ->first();
    }

    public function forget(string $token): void
    {
        // Signed tokens are stateless; nothing to invalidate server-side.
    }
}
