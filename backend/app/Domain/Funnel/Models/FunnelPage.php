<?php

declare(strict_types=1);

namespace App\Domain\Funnel\Models;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Enums\PageStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $merchant_id
 * @property int $store_id
 * @property string $name
 * @property string $slug
 * @property string|null $template_key
 * @property string $page_type
 * @property PageStatus $status
 * @property array<string, mixed> $draft_schema
 * @property int|null $published_version_id
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Merchant $merchant
 * @property-read Store $store
 * @property-read PageVersion|null $publishedVersion
 */
class FunnelPage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'merchant_id', 'store_id', 'name', 'slug', 'template_key', 'page_type',
        'status', 'draft_schema', 'published_version_id', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'draft_schema' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return HasMany<PageVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PageVersion::class)->orderByDesc('version');
    }

    /** @return BelongsTo<PageVersion, $this> */
    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(PageVersion::class, 'published_version_id');
    }
}
