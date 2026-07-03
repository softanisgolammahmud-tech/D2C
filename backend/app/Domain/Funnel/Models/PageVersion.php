<?php

declare(strict_types=1);

namespace App\Domain\Funnel\Models;

use App\Enums\PageVersionStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $merchant_id
 * @property int $funnel_page_id
 * @property int $version
 * @property array<string, mixed> $schema
 * @property PageVersionStatus $status
 * @property Carbon|null $published_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PageVersion extends Model
{
    protected $fillable = [
        'merchant_id', 'funnel_page_id', 'version', 'schema', 'status',
        'published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'schema' => 'array',
            'version' => 'integer',
            'status' => PageVersionStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<FunnelPage, $this> */
    public function funnelPage(): BelongsTo
    {
        return $this->belongsTo(FunnelPage::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
