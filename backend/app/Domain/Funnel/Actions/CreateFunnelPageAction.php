<?php

declare(strict_types=1);

namespace App\Domain\Funnel\Actions;

use App\Domain\Funnel\Models\FunnelPage;
use App\Domain\Funnel\Repositories\FunnelPageRepository;
use App\Domain\Funnel\Repositories\PageTemplateRepository;
use App\Enums\PageStatus;
use Illuminate\Support\Str;

class CreateFunnelPageAction
{
    public function __construct(
        private readonly FunnelPageRepository $funnelPageRepository,
        private readonly PageTemplateRepository $pageTemplateRepository,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(int $merchantId, int $storeId, array $data): FunnelPage
    {
        $templateKey = $data['template_key'] ?? null;

        if ($templateKey !== null) {
            $template = $this->pageTemplateRepository->findActiveByKey((string) $templateKey);
            $schema = $template->schema;
            $pageType = $schema['pageType'] ?? 'single_product_cod';
        } else {
            $schema = $this->starterSchema();
            $pageType = $schema['pageType'];
        }

        $slug = $this->uniqueSlug($storeId, (string) ($data['slug'] ?? Str::slug((string) $data['name'])));

        return FunnelPage::query()->create([
            'merchant_id' => $merchantId,
            'store_id' => $storeId,
            'name' => $data['name'],
            'slug' => $slug,
            'template_key' => $templateKey,
            'page_type' => $pageType,
            'status' => PageStatus::Draft,
            'draft_schema' => $schema,
        ]);
    }

    private function uniqueSlug(int $storeId, string $base): string
    {
        $base = $base !== '' ? $base : 'page';
        $slug = $base;
        $suffix = 2;

        while ($this->funnelPageRepository->slugExistsInStore($storeId, $slug)) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * Minimal valid document for pages created without a template.
     *
     * @return array<string, mixed>
     */
    private function starterSchema(): array
    {
        return [
            'pageType' => 'single_product_cod',
            'templateKey' => null,
            'theme' => [
                'primaryColor' => '#111827',
                'accentColor' => '#ef4444',
                'fontHeading' => 'Inter',
                'fontBody' => 'Inter',
            ],
            'seo' => [
                'title' => 'New landing page',
                'description' => '',
                'ogImage' => null,
            ],
            'settings' => [
                'stickyOrderButton' => true,
                'whatsappEnabled' => false,
                'animationIntensity' => 'subtle',
            ],
            'sections' => [
                [
                    'id' => 'hero-1',
                    'type' => 'hero_single_product',
                    'props' => [
                        'headline' => 'Your product headline',
                        'subheadline' => 'A short supporting promise for the offer',
                        'ctaText' => 'Order Now',
                        'ctaAction' => 'open_order_form',
                        'productBinding' => null,
                    ],
                ],
                [
                    'id' => 'order-form-1',
                    'type' => 'cod_order_form',
                    'props' => [
                        'title' => 'Order now — pay on delivery',
                        'fields' => ['name', 'phone', 'address', 'district', 'upazila'],
                        'buttonText' => 'Confirm Order',
                        'productBinding' => null,
                    ],
                ],
            ],
        ];
    }
}
