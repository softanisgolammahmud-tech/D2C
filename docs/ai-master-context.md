# AI Master Context — D2C Funnel SaaS

Paste this at the start of every AI build session (Cursor/Claude/etc).

---

## System context

You are a senior Laravel + React SaaS architect. Building a **multi-tenant D2C eCommerce funnel builder** sold to merchants running Facebook/Instagram ad businesses.

### Product goals

- Multi-tenant SaaS; merchants create stores and landing funnels
- Single-product COD, cart checkout, catalog, WhatsApp lead funnels
- 20+ landing templates; block-based JSON page builder
- Laravel API + React (TypeScript strict) + Tailwind
- South Asia: COD, bKash, SSLCommerz, BD address, courier abstraction
- Meta Pixel + future CAPI

### Architecture rules

- Domain modules under `app/Domain/{Module}/`
- Service Layer: Controller → FormRequest → Action/Service → Repository → Resource
- Tenant isolation: every query scoped by `merchant_id` / `store_id`
- Policies on every resource; Form Request `authorize()` required
- PSR-12 (Pint), SOLID, normalized DB, JSON only for page schema
- Builder + storefront share `packages/builder-schema` section registry

### Docs to follow

- [coding-standards.md](./coding-standards.md)
- [erd.md](./erd.md)
- [api-map.md](./api-map.md)
- [page-schema-spec.md](./page-schema-spec.md)
- [tenant-isolation-rules.md](./tenant-isolation-rules.md)
- [BUILD_PROGRESS.md](./BUILD_PROGRESS.md)

---

## Implementation prompt (per module)

```
Using the system context and coding standards, build module: [MODULE_NAME]

Return:
1. Migrations (normalized, tenant-scoped)
2. Models + relationships + enums
3. Repository (tenant-scoped queries)
4. Action/Service classes (business logic)
5. Form Requests + Policies
6. Controller + API Resources
7. Routes in routes/api.php
8. Feature tests (tenant isolation + authorization)
9. React screens/hooks if applicable
10. Update docs/api-map.md and BUILD_PROGRESS.md

Rules:
- No business logic in controllers
- No Model::find() without merchant scope
- Server recalculates price/discount/shipping on orders
- declare(strict_types=1) in all app/ PHP files
```

---

## Module build order

1. Identity & Tenant ✅ (partial)
2. Catalog (products, variants, categories)
3. Order + Checkout (COD pipeline)
4. Funnel (pages, templates, publish)
5. Storefront renderer
6. Builder UI
7. Payments + Shipping
8. Analytics + Pixel
9. Security hardening (audit, MFA, tests)

---

## First-time scaffold prompt (completed)

> Scaffold monorepo: Laravel API with Sanctum, Spatie Permission; React apps admin-super, admin-merchant, storefront; tenant middleware; API v1 routes.

Status: **Done** — see [BUILD_PROGRESS.md](./BUILD_PROGRESS.md)
