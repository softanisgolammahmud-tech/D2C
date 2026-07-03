<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Merchant\Models\Merchant;
use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property ProductStatus $status
 */
class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'merchant_id', 'title', 'title_bn', 'slug', 'description', 'description_bn',
        'status', 'price_minor', 'compare_at_price_minor', 'sku', 'track_inventory',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'price_minor' => 'integer',
            'compare_at_price_minor' => 'integer',
            'track_inventory' => 'boolean',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    /** @return HasMany<ProductImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product')->withTimestamps();
    }

    public function defaultVariant(): ?ProductVariant
    {
        /** @var ProductVariant|null $default */
        $default = $this->variants()->where('is_default', true)->first()
            ?? $this->variants()->first();

        return $default;
    }
}
