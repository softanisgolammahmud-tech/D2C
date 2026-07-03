<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Funnel\Models\PageTemplate;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $files = glob(__DIR__.'/templates/*.json') ?: [];

        foreach ($files as $file) {
            $payload = json_decode((string) file_get_contents($file), true);

            if (! is_array($payload) || ! isset($payload['key'], $payload['schema'])) {
                continue;
            }

            PageTemplate::query()->updateOrCreate(
                ['key' => $payload['key']],
                [
                    'name' => $payload['name'] ?? $payload['key'],
                    'category' => $payload['category'] ?? 'single_product_cod',
                    'description' => $payload['description'] ?? null,
                    'schema' => $payload['schema'],
                    'sort_order' => (int) ($payload['sort_order'] ?? 0),
                    'is_active' => true,
                ],
            );
        }
    }
}
