# Landing Page JSON Schema Specification

## Concepts

| Concept | Description |
|---------|-------------|
| **Template** | Platform-managed starting layout (`template_key`) |
| **Page instance** | Merchant-owned page linked to a store |
| **Section** | Typed block with `type` + `props` |
| **Published snapshot** | Immutable JSON served to storefront |

## Page schema (draft + published)

```json
{
  "pageType": "single_product_cod",
  "templateKey": "lp_single_product_cod_01",
  "theme": {
    "primaryColor": "#111827",
    "accentColor": "#ef4444",
    "fontHeading": "Inter",
    "fontBody": "Inter"
  },
  "seo": {
    "title": "Hair Oil Offer",
    "description": "Best hair oil landing page",
    "ogImage": null
  },
  "settings": {
    "stickyOrderButton": true,
    "whatsappEnabled": true,
    "animationIntensity": "subtle"
  },
  "sections": [
    {
      "id": "hero-1",
      "type": "hero_single_product",
      "props": {
        "headline": "Stop hair fall naturally",
        "subheadline": "Limited offer today",
        "ctaText": "Order Now",
        "productBinding": { "productId": 12, "variantMode": "single" }
      }
    },
    {
      "id": "order-form-1",
      "type": "cod_order_form",
      "props": {
        "fields": ["name", "phone", "address", "district", "upazila"],
        "buttonText": "Confirm Order"
      }
    }
  ]
}
```

## Section contract

Every section type MUST define:

- `type` — unique string key
- `propsSchema` — Zod schema in `packages/builder-schema`
- `Component` — React renderer for storefront
- `defaultProps` — template seed values
- `editableFields` — builder panel field list

## Section registry (MVP library)

| Type | Purpose |
|------|---------|
| `hero_single_product` | Hero + product image + CTA |
| `video_hero` | Video-led hero |
| `benefits_grid` | Feature bullets |
| `before_after` | Image comparison |
| `testimonial_slider` | Social proof |
| `pricing_offer` | Price + discount |
| `cod_order_form` | COD order form |
| `sticky_cta_bar` | Mobile sticky buy bar |
| `whatsapp_strip` | WhatsApp CTA |
| `faq_accordion` | FAQ |
| `guarantee_box` | Trust / refund |
| `countdown_offer` | Urgency timer |
| `footer` | Links + legal |

## Product binding

```json
"productBinding": {
  "productId": 12,
  "variantMode": "single" | "selector",
  "defaultVariantId": 45
}
```

Storefront resolves product from API at render time — never trust client prices.

## CTA actions

| Action | Behavior |
|--------|----------|
| `scroll_to_section` | Scroll to section id |
| `open_order_form` | Focus COD form |
| `add_to_cart` | Add bound product |
| `whatsapp` | Open wa.me with prefilled message |
| `external_url` | Open URL |

## Publish pipeline

```
Draft → Zod validate → Preview (signed URL) → Publish → Immutable snapshot → CDN cache bust
```

## Validation rules

- `sections` array min 1 item
- Each section `id` unique within page
- `type` must exist in registry
- `props` must pass section Zod schema
- Published pages cannot reference draft-only products
