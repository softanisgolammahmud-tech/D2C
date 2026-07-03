# Product Requirements Document (PRD)

## 1. Product overview

**Name:** D2C Funnel Commerce SaaS  
**Type:** Multi-tenant white-label funnel builder + commerce OS  
**Target market:** Bangladesh / South Asia — Facebook/Instagram ad-driven D2C merchants  
**Core value:** Launch high-converting landing pages, take COD/online orders, manage fulfilment — without coding

## 2. User roles

| Role | Surface | Capabilities |
|------|---------|--------------|
| Platform Owner | Super Admin | Merchants, plans, templates, billing, security |
| Platform Admin | Super Admin | Merchant management, support (audited) |
| Platform Support | Super Admin | Limited merchant peek, impersonation (logged) |
| Merchant Owner | Merchant Admin | Full store: products, pages, orders, team, billing |
| Merchant Admin | Merchant Admin | Operations minus destructive security/billing |
| Merchant Marketer | Merchant Admin | Pages, coupons, pixel, analytics |
| Merchant Order Manager | Merchant Admin | Orders, shipping, COD verification |
| Merchant Content Editor | Merchant Admin | Pages, media, FAQs only |
| Store Visitor | Storefront | Browse, order, checkout (guest) |

## 3. Merchant use cases (MVP)

1. Sign up → create store → connect domain/subdomain
2. Add product with variants, images, COD price
3. Pick landing template → edit copy/images → publish
4. Run Meta ads → traffic hits landing → COD order or checkout
5. Manage orders in admin → call verify → ship via courier
6. Connect Meta Pixel → track ViewContent, Purchase
7. Invite team member with limited role

## 4. MVP scope vs later

### MVP (Phase 1 — sellable)

- Auth: platform + merchant (Sanctum)
- Merchants, stores, domains, plans
- Products, variants, categories, basic inventory
- COD direct order form + cart checkout
- 5–8 landing templates + basic editor
- Storefront renderer (mobile-first, animated hero)
- SSLCommerz + COD + manual bKash
- Meta Pixel client events + UTM capture
- Super admin: merchants, templates, plans

### Phase 2

- 20 templates, full DnD builder
- CAPI, Steadfast API, SMS, abandoned cart
- Coupons, shipping zones, BD address dropdowns
- Analytics dashboard, COD call workflow

### Phase 3

- Custom domains + SSL, PostgreSQL migration
- White-label/agency mode, pen test, scale

## 5. Non-functional requirements

- Mobile-first storefront; LCP < 2.5s on 4G
- Tenant isolation: zero cross-merchant data leak
- PSR-12, SOLID, Service Layer architecture
- API versioned `/api/v1`
- 99.5% uptime target (post-MVP)

## 6. Success metrics

- Merchant publishes first landing page < 30 min
- COD order flow < 60s on mobile
- Cross-tenant auth tests: 100% pass
- 20 templates in library at MVP complete
