<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\Security\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ActivityLogWriter
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function write(
        Request $request,
        string $action,
        ?User $actor = null,
        ?int $merchantId = null,
        ?Model $subject = null,
        array $metadata = [],
    ): void {
        $actorType = 'system';
        if ($actor !== null && $actor->user_type !== null) {
            $actorType = $actor->user_type->value;
        }

        ActivityLog::query()->create([
            'actor_type' => $actorType,
            'actor_id' => $actor?->id,
            'merchant_id' => $merchantId,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }
}
