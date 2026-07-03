<?php

declare(strict_types=1);

namespace App\Support;

final class ProductMediaStorage
{
    public static function disk(): string
    {
        return 'catalog';
    }

    public static function url(string $path): string
    {
        if (str_starts_with($path, 'http')) {
            return $path;
        }

        return \Illuminate\Support\Facades\Storage::disk(self::disk())->url($path);
    }
}
