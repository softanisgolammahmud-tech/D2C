<?php

declare(strict_types=1);

namespace App\Domain\Funnel\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string $category
 * @property string|null $description
 * @property array<string, mixed> $schema
 * @property bool $is_active
 * @property int $sort_order
 */
class PageTemplate extends Model
{
    protected $fillable = [
        'key', 'name', 'category', 'description', 'schema', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'schema' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
