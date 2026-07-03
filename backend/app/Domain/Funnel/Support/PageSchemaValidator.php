<?php

declare(strict_types=1);

namespace App\Domain\Funnel\Support;

/**
 * Server-side structural validation of the page JSON document.
 *
 * Mirrors the Zod schemas in frontend/packages/builder-schema. The frontend
 * performs full prop-level validation; the server enforces the structural
 * contract so no malformed document can be stored or published.
 */
class PageSchemaValidator
{
    public const PAGE_TYPES = [
        'single_product_cod',
        'single_product_checkout',
        'catalog',
        'lead',
    ];

    public const CTA_ACTIONS = [
        'scroll_to_section',
        'open_order_form',
        'add_to_cart',
        'whatsapp',
        'external_url',
    ];

    /**
     * Section type => list of required prop keys.
     *
     * @var array<string, array<int, string>>
     */
    public const SECTION_TYPES = [
        'hero_single_product' => ['headline', 'ctaText', 'ctaAction'],
        'video_hero' => ['headline', 'videoUrl', 'ctaText', 'ctaAction'],
        'benefits_grid' => ['items'],
        'before_after' => ['beforeImageUrl', 'afterImageUrl', 'beforeLabel', 'afterLabel'],
        'testimonial_slider' => ['items'],
        'pricing_offer' => ['showCompareAtPrice', 'ctaText', 'ctaAction'],
        'cod_order_form' => ['fields', 'buttonText'],
        'sticky_cta_bar' => ['text', 'buttonText', 'ctaAction'],
        'whatsapp_strip' => ['phoneNumber', 'message', 'buttonText'],
        'faq_accordion' => ['items'],
        'guarantee_box' => ['title', 'description'],
        'countdown_offer' => ['title', 'endsAt', 'expiredText'],
        'footer' => [],
    ];

    /**
     * Validate a decoded page document. Returns a flat list of error messages;
     * an empty list means the document is structurally valid.
     *
     * @param  array<string, mixed>  $document
     * @return array<int, string>
     */
    public function validate(array $document): array
    {
        $errors = [];

        $pageType = $document['pageType'] ?? null;
        if (! is_string($pageType) || ! in_array($pageType, self::PAGE_TYPES, true)) {
            $errors[] = 'pageType must be one of: '.implode(', ', self::PAGE_TYPES);
        }

        foreach (['theme', 'seo', 'settings'] as $key) {
            if (! isset($document[$key]) || ! is_array($document[$key])) {
                $errors[] = "{$key} object is required";
            }
        }

        $sections = $document['sections'] ?? null;
        if (! is_array($sections) || $sections === []) {
            $errors[] = 'sections must be a non-empty array';

            return $errors;
        }

        $seenIds = [];

        foreach (array_values($sections) as $index => $section) {
            $label = "sections[{$index}]";

            if (! is_array($section)) {
                $errors[] = "{$label} must be an object";

                continue;
            }

            $id = $section['id'] ?? null;
            if (! is_string($id) || $id === '') {
                $errors[] = "{$label}.id is required";
            } elseif (isset($seenIds[$id])) {
                $errors[] = "{$label}.id \"{$id}\" is duplicated";
            } else {
                $seenIds[$id] = true;
            }

            $type = $section['type'] ?? null;
            if (! is_string($type) || ! array_key_exists($type, self::SECTION_TYPES)) {
                $errors[] = "{$label}.type is not a registered section type";

                continue;
            }

            $props = $section['props'] ?? null;
            if (! is_array($props)) {
                $errors[] = "{$label}.props must be an object";

                continue;
            }

            foreach (self::SECTION_TYPES[$type] as $requiredKey) {
                if (! array_key_exists($requiredKey, $props)) {
                    $errors[] = "{$label}.props.{$requiredKey} is required for {$type}";
                }
            }

            if (isset($props['ctaAction']) && ! in_array($props['ctaAction'], self::CTA_ACTIONS, true)) {
                $errors[] = "{$label}.props.ctaAction is invalid";
            }
        }

        return $errors;
    }

    /**
     * Collect all bound product ids referenced by sections.
     *
     * @param  array<string, mixed>  $document
     * @return array<int, int>
     */
    public function boundProductIds(array $document): array
    {
        $ids = [];

        foreach ((array) ($document['sections'] ?? []) as $section) {
            if (! is_array($section)) {
                continue;
            }

            $binding = $section['props']['productBinding'] ?? null;

            if (is_array($binding) && isset($binding['productId']) && is_numeric($binding['productId'])) {
                $ids[] = (int) $binding['productId'];
            }
        }

        return array_values(array_unique($ids));
    }
}
