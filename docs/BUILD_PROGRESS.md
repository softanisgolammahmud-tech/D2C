# Build Progress

> **Sync rule:** Update this file after every build session.

**Last updated:** 2026-07-03 (Session 11 — Merchant modules: dashboard, coupons, shipping, pixel, analytics, team)

---

## Documentation status: COMPLETE

See [docs/README.md](./README.md)

---

## Code status

### ✅ Done

**Foundation**
- Laravel 12 API, Sanctum, Spatie Permission, PHPStan, Pint
- React 19 apps: admin-super, admin-merchant, storefront
- Docker Compose, CI, CORS, `.gitignore`
- Auth (platform + merchant), tenant middleware
- Phase 0 docs (15 files)

**Catalog module**
- Migrations: `categories`, `products`, `product_variants`, `product_images`, `category_product`
- Models, enums (`ProductStatus`), repositories, actions
- Policies: `ProductPolicy`, `CategoryPolicy`
- Form Requests with tenant-scoped validation
- API Resources: Product, Variant, Image, Category
- Merchant API: full product CRUD, category CRUD, image upload, stock adjust
- Storefront API: `GET /store/products`, `GET /store/products/{slug}`
- Tenant-scoped route model binding via `TenantResolver`
- `CatalogSeeder` — demo hair oil + kitchen chopper
- Feature tests: 7 passed (tenant isolation, category update, stock adjust)
- **Merchant frontend:** login, products list/form, categories, image upload, delete

**Orders module (foundation)**
- Migrations: `customers`, `orders`, `order_items`
- Enums: order status, payment status, payment method, order source
- Domain models: `Customer`, `Order`, `OrderItem`
- Action: `CreateCodOrderAction` with server-side line-item/total recalculation
- Storefront API: `POST /api/v1/store/orders/cod`
- Feature tests: `StoreCodOrderTest` (2 passed)
- Merchant API: `GET /merchant/orders`, `GET /merchant/orders/{id}`, `PATCH /merchant/orders/{id}/status`
- Order status transition validator: `UpdateOrderStatusAction`
- Feature tests: `MerchantOrderManagementTest` (4 passed)
- Merchant customers API: `GET /merchant/customers`, `GET /merchant/customers/{id}`
- `OrderSeeder` — demo COD order for demo merchant
- Feature tests: `MerchantCustomerTenantIsolationTest` (2 passed)
- **Merchant frontend:** orders list/detail with status actions, customers list

**Security hardening (partial)**
- Request throttling added for merchant/platform login endpoints and storefront COD order endpoint
- Audit log infrastructure added: `activity_logs` migration + model + writer service
- Critical event logging implemented:
  - `merchant.auth.login` / `merchant.auth.login.failed`
  - `platform.auth.login` / `platform.auth.login.failed`
  - `merchant.order.status.change` with from/to metadata
- Feature tests added for login throttling, storefront COD throttling, and order status audit logs

**Funnel module (pages, templates, publish)**
- Migrations: `page_templates`, `funnel_pages`, `page_versions` (tenant-scoped, unique `(store_id, slug)`)
- Enums: `PageStatus` (draft/published/archived), `PageVersionStatus` (published/superseded)
- Models: `PageTemplate`, `FunnelPage`, `PageVersion`; repositories tenant-scoped
- Actions: `CreateFunnelPageAction` (from template or blank starter), `UpdateFunnelPageAction`, `PublishFunnelPageAction` (immutable snapshot, supersedes prior version, blocks inactive product bindings)
- Server-side page JSON validation: `PageSchemaValidator` + `ValidPageSchema` rule (mirrors builder-schema Zod contract)
- `FunnelPagePolicy` (incl. `publish`), FormRequests with policy `authorize()`
- Merchant API: funnel-pages CRUD + publish, `GET /merchant/funnel-templates`
- Storefront API: `GET /store/pages/{slug}` — serves published snapshot only
- Publish events audited via `ActivityLogWriter` (`merchant.funnel_page.publish`)
- Template seeds: `database/seeders/templates/{lp_cod_01,lp_cod_02,lp_checkout_01}.json` + `TemplateSeeder`; `FunnelSeeder` publishes demo page `hair-oil-offer` bound to demo product
- Feature tests: `FunnelPageTest` (9 passed — tenant isolation, authz, schema validation, publish/versioning/audit, storefront draft protection)

**`packages/builder-schema` (frontend/packages/builder-schema)**
- Zod schemas + TS types for the page document (theme/seo/settings/sections per page-schema-spec)
- 13 MVP section prop schemas + discriminated union; unique-section-id refinement
- Section registry: type → label, propsSchema, defaultProps, builder field descriptors; `createSection()` factory
- Shared by storefront renderer and admin builder (npm workspace `@d2c/builder-schema`)

**Storefront app (frontend/storefront)**
- Real app replacing the Vite stub: React Query + Router + Tailwind v4
- Store bootstrap from `GET /store/bootstrap` (domain-resolved; dev proxy rewrites Host to `VITE_STORE_DOMAIN`, default `demo-store.localhost`)
- Landing renderer at `/p/{slug}`: fetches published schema, renders all 13 section types via builder-schema, theme CSS vars, CTA actions (order form scroll, WhatsApp, buy now), countdown, sticky mobile CTA
- Product listing (`/`) + product detail (`/products/{slug}`) with variant selector
- COD order form posting to `POST /store/orders/cod` (BD fields: name, phone, address, district→city, upazila→area)

**Builder UI (frontend/admin-merchant)**
- `/funnel`: pages list, create from template (or blank), publish, delete
- `/funnel/{id}/edit`: section list with add/remove/up/down reorder, per-section prop forms generated from builder-schema field descriptors, page name/slug/SEO/theme editing, Zod validation before save, save draft + publish

**Platform (super admin) management module**
- Backend domain layer `app/Domain/Platform/`: `MerchantAccountRepository` (paginated list w/ search + status filter, detail, usage counts), `CreateMerchantAction` (transactional: merchant + owner user w/ `merchant_owner` role + subscription + default store + optional verified domain), `SetMerchantStatusAction`, `UpsertPlanAction`, `UpsertPageTemplateAction`
- Platform API: merchants list/create/detail/suspend/activate, plans list/create/update, templates list/create/update/enable/disable (all `auth:sanctum` + `platform` middleware)
- Policies: `MerchantPolicy`, `PlanPolicy`, `PageTemplatePolicy`; FormRequests with policy-backed `authorize()`; API Resources (`PlatformMerchantResource`, `PlanResource`, `SubscriptionResource`, `PlatformPageTemplateResource`)
- Template create/update reuses the Funnel module's `PageSchemaValidator` (`ValidPageSchema` rule) — invalid page schema JSON rejected with 422
- Suspension enforcement: suspended merchants blocked at merchant login (403 + `merchant.auth.login.blocked` audit), `EnsureMerchantContext` (403 for existing tokens), and `ResolveStoreFromDomain` (storefront returns 410)
- Audit logging per audit-log-spec: `platform.merchant.create/suspend/activate`, `platform.plan.create/update`, `platform.template.create/update/publish/unpublish`
- Eloquent relation generics + model `@property` docblocks added (Merchant, Store, StoreDomain, Plan, Subscription, User) — all platform module files pass PHPStan level 6
- Feature tests: `tests/Feature/Platform/` — `PlatformAccessTest` (guest 401, merchant user 403), `PlatformMerchantManagementTest` (provisioning, search/filter, detail + usage, suspend/activate flow incl. login/API/storefront blocking), `PlatformPlanManagementTest`, `PlatformTemplateManagementTest` (invalid schema rejection, enable/disable hides from merchant listing) — 15 tests
- **Super admin frontend (frontend/admin-super):** real app replacing the Vite stub — React Query + Router + Tailwind v4 mirroring admin-merchant architecture; login (platform auth), merchants list w/ search + status filter, merchant detail (usage stats, subscription, team, stores, suspend/activate), create-merchant wizard, plans list + inline create/edit form, templates list + enable/disable + JSON schema editor with client-side JSON validation (dev server port 5174, proxies `/api` → :8000)

**Payments + webhooks module (Session 10)**
- Migrations: `payments` (tenant-scoped, provider/method/status, `amount_minor`, transaction/reference ids, unique `idempotency_key`, `gateway_payload` JSON, verified_by/at), `shipments` (tenant-scoped, courier provider + tracking code unique per provider, status, `raw_payload` JSON)
- Enums: `PaymentStatus` extended with payment-record states (`pending`, `pending_verification`, `rejected`, `cancelled`); new `ShipmentStatus` (pending/picked_up/in_transit/delivered/returned/failed)
- Domain `app/Domain/Payment/`: `PaymentGatewayAdapter` contract (Strategy) + adapters:
  - `SslcommerzGateway` — sandbox session-create (`/gwprocess/v4/api.php`, config-driven base URL + credentials in `config/services.php`), redirect URL, IPN `verify_sign` hash verification per SSLCommerz spec, validation-API confirmation (`validationserverAPI.php`), amount/currency cross-check; throws a clear 422 "not configured" domain error when credentials are absent (never fakes success)
  - `BkashManualGateway` — customer submits TrxID + sender number; payment created as `pending_verification`; duplicate TrxID per merchant rejected via idempotency key
- `CheckoutAction` — `POST /store/checkout` with `payment.method` = cod | bkash_manual | sslcommerz; reuses `CreateCodOrderAction` (now parameterized by method/source) so totals are always recomputed server-side; throttled like `store.cod`
- Merchant API: `GET /merchant/payments` (status/method filters), `PATCH /merchant/payments/{id}/verify|reject` (`PaymentPolicy` + FormRequest authorize, `VerifyManualPaymentAction` updates order payment status + auto-confirms paid orders, audited: `merchant.payment.verify/reject`)
- Webhooks (no auth, signed): `POST /webhooks/payments/sslcommerz` (hash + validation API, idempotent by transaction — terminal payments never re-processed, order state sync per order-state-machine, 401 + `webhook.payment.rejected` audit on bad signature), `POST /webhooks/couriers/{provider}` (HMAC-SHA256 of raw body in `X-Webhook-Signature` against per-provider secret, idempotent shipment status update, order sync processing→shipped→delivered/returned, audited)
- Raw webhook payloads stored on payment/shipment JSON columns (signature material stripped per audit-log-spec)
- New env: `SSLCOMMERZ_BASE_URL/STORE_ID/STORE_PASSWORD/VALIDATE_VIA_API`, `COURIER_STEADFAST_WEBHOOK_SECRET`, `COURIER_PATHAO_WEBHOOK_SECRET` (documented in `.env.example`)
- Storefront bootstrap now returns `payment_methods` (sslcommerz only when configured); order form extended with payment method selector (COD default, bKash TrxID + sender fields, SSLCommerz redirect), `/payment/result` page for gateway returns
- Feature tests: `tests/Feature/Payments/` — `StoreCheckoutTest` (8), `MerchantPaymentManagementTest` (5, incl. tenant isolation + audit), `PaymentWebhookTest` (8, incl. signature rejection, idempotent redelivery, amount mismatch), `CourierWebhookTest` (7) — 28 tests
- Payment/Shipping/Order models carry relation generics + `@property` docblocks — all payments-module files pass PHPStan level 6

**Merchant modules (Session 11)**
- Migrations: `coupons`, `shipping_zones`, `merchant_integrations`, `store_events`, `team_invites`, `orders.coupon_id`, `merchant_user.role`
- Dashboard: `GET /merchant/dashboard` — orders today/7d/30d, revenue, pending, top products, recent orders
- Coupons: full CRUD + `CouponValidator` service; checkout/COD accept `coupon_code`, server-side discount; audited
- Shipping zones: full CRUD + `ShippingFeeResolver`; checkout computes shipping from customer district; rejects client shipping mismatch when zones exist
- Meta Pixel: `merchant_integrations` table (type `pixel`), encrypted `access_token`, bootstrap exposes `pixel_id` only; storefront Meta Pixel + PageView/Purchase events
- Analytics: `POST /store/events` + `GET /merchant/analytics/summary` (page views, sessions, conversion, revenue, top landing pages)
- Team: invites via mail notification, accept token API, list/revoke/remove (last-owner guard), audited
- Feature tests: `tests/Feature/Merchant/` — 11 tests (dashboard, coupons, shipping, checkout coupon/shipping, pixel, analytics, team)
- **Merchant frontend:** dashboard, coupons, analytics, shipping zones, pixel settings, team screens + nav
- **Storefront:** analytics session tracking, Meta Pixel injection, coupon field on order form

**Security + infrastructure (Session 11b)**
- Platform MFA: TOTP (`pragmarx/google2fa`), encrypted signed `mfa_token` challenge, enable/confirm/disable endpoints, recovery codes column, audit events
- `SecurityHeadersMiddleware` on API (CSP, X-Frame-Options DENY, nosniff, Referrer-Policy)
- CORS: `CORS_ALLOWED_ORIGINS` in `config/cors.php` + `.env.example`
- Queued `SendOrderConfirmationNotification` + `OrderPlacedNotification` from `CreateCodOrderAction`
- `TenantCache` helper + storefront bootstrap cache (TTL 300)
- `catalog` filesystem disk (S3 when `AWS_BUCKET` set)
- PHPStan level 6: **0 errors**; `pint --test` passes repo-wide
- Tests: `tests/Feature/Auth/PlatformMfaTest.php` (6 tests)

### 🔄 In progress

- Cart endpoint (checkout for single-product orders is live)
- Policies on remaining resources; cross-tenant test coverage expansion

### ⏳ Pending

- Honeypot + velocity checks on storefront COD (T4)
- Platform impersonation (reason + audit + timeout, T9)
- Remaining 17 landing templates (Phase 2)
- Preview signed URLs + CDN cache busting for published pages
- Animated storefront renderer (animation intensity currently unused)
- `packages/shared-types`

---

## Live API (current)

| Method | Endpoint |
|--------|----------|
| POST | `/api/v1/platform/auth/mfa/verify` |
| POST | `/api/v1/platform/auth/mfa/enable` |
| POST | `/api/v1/platform/auth/mfa/confirm` |
| POST | `/api/v1/platform/auth/mfa/disable` |
| GET/POST | `/api/v1/platform/merchants` |
| GET | `/api/v1/platform/merchants/{id}` |
| PATCH | `/api/v1/platform/merchants/{id}/suspend` |
| PATCH | `/api/v1/platform/merchants/{id}/activate` |
| GET/POST | `/api/v1/platform/plans` |
| PATCH | `/api/v1/platform/plans/{id}` |
| GET/POST | `/api/v1/platform/templates` |
| PATCH | `/api/v1/platform/templates/{id}` |
| PATCH | `/api/v1/platform/templates/{id}/enable` |
| PATCH | `/api/v1/platform/templates/{id}/disable` |
| GET/POST | `/api/v1/merchant/products` |
| GET/PUT/DELETE | `/api/v1/merchant/products/{id}` |
| POST | `/api/v1/merchant/products/{product}/images` |
| PATCH | `/api/v1/merchant/products/{product}/variants/{variant}/stock` |
| GET/POST | `/api/v1/merchant/categories` |
| GET/PUT/DELETE | `/api/v1/merchant/categories/{id}` |
| GET | `/api/v1/merchant/orders` |
| GET | `/api/v1/merchant/orders/{id}` |
| PATCH | `/api/v1/merchant/orders/{id}/status` |
| GET | `/api/v1/merchant/customers` |
| GET | `/api/v1/merchant/customers/{id}` |
| GET | `/api/v1/merchant/payments` |
| PATCH | `/api/v1/merchant/payments/{id}/verify` |
| PATCH | `/api/v1/merchant/payments/{id}/reject` |
| GET | `/api/v1/merchant/dashboard` |
| GET/POST/PUT/DELETE | `/api/v1/merchant/coupons` |
| GET | `/api/v1/merchant/analytics/summary` |
| GET/POST/PUT/PATCH/DELETE | `/api/v1/merchant/integrations/pixel` |
| GET/POST/PUT/DELETE | `/api/v1/merchant/shipping/zones` |
| GET/POST | `/api/v1/merchant/team` |
| DELETE | `/api/v1/merchant/team/invites/{id}` |
| DELETE | `/api/v1/merchant/team/members/{userId}` |
| POST | `/api/v1/merchant/team/accept` |
| POST | `/api/v1/store/events` |
| GET | `/api/v1/merchant/funnel-templates` |
| GET/POST | `/api/v1/merchant/funnel-pages` |
| GET/PUT/DELETE | `/api/v1/merchant/funnel-pages/{id}` |
| POST | `/api/v1/merchant/funnel-pages/{id}/publish` |
| POST | `/api/v1/store/orders/cod` |
| POST | `/api/v1/store/checkout` |
| GET | `/api/v1/store/products` |
| GET | `/api/v1/store/products/{slug}` |
| GET | `/api/v1/store/pages/{slug}` |
| POST | `/api/v1/webhooks/payments/{provider}` |
| POST | `/api/v1/webhooks/couriers/{provider}` |

---

## Local setup

```bash
cd backend
php artisan migrate
php artisan db:seed
php artisan storage:link   # required for image uploads
php artisan serve
php artisan test

cd ../frontend
npm install                 # installs all workspaces incl. packages/builder-schema
npm run dev:merchant        # port 5173, proxies /api → :8000
npm run dev:super           # port 5174, proxies /api → :8000 (super admin)
npm run dev:storefront      # port 5175, proxies /api → :8000 with Host: demo-store.localhost
```

**Demo login:** `merchant@demo.local` / `password` (merchant), `owner@d2c.local` / `password` (super admin)

**Demo products after seed:** Herbal Hair Oil, Kitchen Chopper Pro

**Demo order after seed:** 1 COD order (Rahim Uddin, Hair Oil)

**Demo funnel page after seed:** `hair-oil-offer` (published, template `lp_cod_01`) — open storefront `/p/hair-oil-offer`

---

## Next session

**Checkout + cart endpoints** — cart, online checkout flow; then remaining templates + preview URLs

---

## CI status (added 2026-07-03)

GitHub Actions pipeline now exists at `.github/workflows/ci.yml` (push to `main` + all PRs), with `backend/pint.json` (PSR-12 + `declare_strict_types`).

| Job | What it runs | Status (local verification) |
|-----|--------------|------------------------------|
| `backend-tests` | composer install (cached), `.env` setup, sqlite migrate smoke test, `php artisan test` (suite uses sqlite `:memory:` per `phpunit.xml` — no DB service container) | ✅ 89 tests pass |
| `backend-static` | `phpstan analyse --memory-limit=1G` + `pint --test` | ✅ PHPStan 0 errors; pint passes |
| `frontend` | Node 20, `npm ci` at `frontend/`, `npm run lint` + `npm run build` per workspace (`--if-present` for stub workspaces) | ✅ lint + all 3 builds pass |

**`backend-static`:** PHPStan level 6 at 0 errors; `vendor/bin/pint --test` passes (Session 11).
