<?php

declare(strict_types=1);

namespace App\Domain\Payment\Support;

use Illuminate\Database\Eloquent\Model;

final class WebhookResult
{
    public const PROCESSED = 'processed';

    public const DUPLICATE = 'duplicate';

    public const INVALID_SIGNATURE = 'invalid_signature';

    public const VALIDATION_FAILED = 'validation_failed';

    public const UNKNOWN_SUBJECT = 'unknown_subject';

    public const UNSUPPORTED = 'unsupported';

    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly string $outcome,
        public readonly ?Model $subject = null,
        public readonly array $context = [],
    ) {
    }

    public function ok(): bool
    {
        return in_array($this->outcome, [self::PROCESSED, self::DUPLICATE], true);
    }
}
