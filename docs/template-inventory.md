# Landing Page Template Inventory (20)

Build **sections first**, then compose templates from section instances.

## A. Single Product COD (6)

| # | Key | Name | Sections (order) |
|---|-----|------|------------------|
| 1 | `lp_cod_01` | Hero + Benefits + COD | hero, benefits_grid, testimonial_slider, cod_form, footer |
| 2 | `lp_cod_02` | Video Sales COD | video_hero, pricing_offer, cod_form, faq, sticky_cta |
| 3 | `lp_cod_03` | Before/After Beauty | hero, before_after, benefits_grid, cod_form, guarantee |
| 4 | `lp_cod_04` | Long-form Problem-Solution | hero, how_it_works, benefits_grid, testimonial, cod_form |
| 5 | `lp_cod_05` | Gadget Demo COD | video_hero, comparison, pricing, cod_form, whatsapp_strip |
| 6 | `lp_cod_06` | Countdown Scarcity COD | countdown_offer, hero, pricing_offer, cod_form, sticky_cta |

## B. Single Product Checkout (4)

| # | Key | Name | Sections |
|---|-----|------|----------|
| 7 | `lp_checkout_01` | Minimal Buy Now | hero, pricing_offer, add_to_cart_cta, footer |
| 8 | `lp_checkout_02` | Premium Story | hero, founder_story, benefits, testimonial, checkout_cta |
| 9 | `lp_checkout_03` | Bundle First | bundle_cards, pricing_offer, checkout_cta, faq |
| 10 | `lp_checkout_04` | Compare + FAQ Checkout | comparison, faq, testimonial, checkout_cta |

## C. Catalog / Collection (3)

| # | Key | Name | Sections |
|---|-----|------|----------|
| 11 | `lp_catalog_01` | Mini Store Home | hero, product_grid, category_strip, footer |
| 12 | `lp_catalog_02` | Category Sale | hero, product_grid, countdown_offer, sticky_cta |
| 13 | `lp_catalog_03` | Best Sellers Grid | testimonial, product_grid, pricing_banner, footer |

## D. Lead + WhatsApp Hybrid (3)

| # | Key | Name | Sections |
|---|-----|------|----------|
| 14 | `lp_lead_01` | Callback Request | hero, lead_form, trust_badges, footer |
| 15 | `lp_lead_02` | WhatsApp Order | hero, whatsapp_strip, benefits, product_summary |
| 16 | `lp_lead_03` | Skincare Quiz Lead | quiz_steps, lead_form, testimonial, whatsapp_strip |

## E. Seasonal / Flash (2)

| # | Key | Name | Sections |
|---|-----|------|----------|
| 17 | `lp_flash_01` | Eid Flash Sale | countdown, product_grid, cod_form, guarantee |
| 18 | `lp_flash_02` | Limited Stock Mega | urgency_banner, hero, pricing, cod_form |

## F. Brand Trust (2)

| # | Key | Name | Sections |
|---|-----|------|----------|
| 19 | `lp_trust_01` | Brand Intro + Best Seller | founder_story, hero, testimonial, cod_form |
| 20 | `lp_trust_02` | Review Heavy Trust | testimonial_slider, guarantee, faq, cod_form |

## MVP build order

1. Templates **1, 2, 7** (COD + checkout baseline)
2. Add sections as needed for each group
3. Full 20 by Phase 2

## Per-template checklist

- [ ] Use case defined
- [ ] Section list + prop defaults
- [ ] Mobile behavior (sticky CTA)
- [ ] Product binding example
- [ ] Analytics events mapped
- [ ] Seed JSON in `database/seeders/templates/`
