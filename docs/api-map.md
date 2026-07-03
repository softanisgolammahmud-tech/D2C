# API Route Map

Base URL: `http://localhost:8000/api/v1`  
Auth: `Authorization: Bearer {token}` (Sanctum)

## Live endpoints (implemented)

### Health

| Method | Path | Auth | Description |
|--------|------|------|-------------|
| GET | `/health` | None | API health check |

### Platform (Super Admin)

| Method | Path | Auth | Description |
|--------|------|------|-------------|
| POST | `/platform/auth/login` | None + throttle (`auth.login`) | Login `{ email, password }` |
| GET | `/platform/auth/me` | Sanctum + platform | Current user |
| POST | `/platform/auth/logout` | Sanctum + platform | Revoke token |
| GET | `/platform/merchants` | Sanctum + platform | Paginated list (filter: `search`, `status`) incl. plan + counts |
| POST | `/platform/merchants` | Sanctum + platform | Provision merchant + owner user + subscription + default store (+ optional domain), audited |
| GET | `/platform/merchants/{id}` | Sanctum + platform | Detail incl. stores/domains, subscription, team, usage counts |
| PATCH | `/platform/merchants/{id}/suspend` | Sanctum + platform | Suspend (blocks merchant login/API 403, storefront 410), audited |
| PATCH | `/platform/merchants/{id}/activate` | Sanctum + platform | Reactivate a suspended merchant, audited |
| GET | `/platform/plans` | Sanctum + platform | List all plans incl. subscriber counts |
| POST | `/platform/plans` | Sanctum + platform | Create plan (`price_minor` in minor units), audited |
| PATCH | `/platform/plans/{id}` | Sanctum + platform | Update plan, audited |
| GET | `/platform/templates` | Sanctum + platform | Full template library (incl. inactive) |
| POST | `/platform/templates` | Sanctum + platform | Create page template (schema validated server-side), audited |
| PATCH | `/platform/templates/{id}` | Sanctum + platform | Update template (schema validated), audited |
| PATCH | `/platform/templates/{id}/enable` | Sanctum + platform | Enable template for merchants, audited |
| PATCH | `/platform/templates/{id}/disable` | Sanctum + platform | Disable template, audited |

### Merchant Admin

| Method | Path | Auth | Headers | Description |
|--------|------|------|---------|-------------|
| POST | `/merchant/auth/login` | None + throttle (`auth.login`) | — | Login |
| GET | `/merchant/auth/me` | Sanctum + merchant.context | `X-Merchant-Id` optional | Profile + merchants + stores |
| POST | `/merchant/auth/logout` | Sanctum + merchant.context | — | Revoke token |
| GET | `/merchant/orders` | Sanctum + merchant.context | `X-Merchant-Id` required for multi-merchant users | List merchant orders |
| GET | `/merchant/orders/{id}` | Sanctum + merchant.context | `X-Merchant-Id` required for multi-merchant users | Order detail |
| PATCH | `/merchant/orders/{id}/status` | Sanctum + merchant.context | `X-Merchant-Id` required for multi-merchant users | Status transition (validated) |
| GET | `/merchant/customers` | Sanctum + merchant.context | `X-Merchant-Id` required for multi-merchant users | List customers |
| GET | `/merchant/customers/{id}` | Sanctum + merchant.context | `X-Merchant-Id` required for multi-merchant users | Customer detail |
| GET | `/merchant/payments` | Sanctum + merchant.context | `X-Merchant-Id` required for multi-merchant users | List payments (filter: `status`, `method`) |
| PATCH | `/merchant/payments/{id}/verify` | Sanctum + merchant.context | `X-Merchant-Id` required for multi-merchant users | Approve manual (bKash) payment → paid + order confirmed, audited |
| PATCH | `/merchant/payments/{id}/reject` | Sanctum + merchant.context | `X-Merchant-Id` required for multi-merchant users | Reject manual payment (optional `note`), audited |
| GET | `/merchant/dashboard` | Sanctum + merchant.context | `X-Merchant-Id` required for multi-merchant users | KPI summary (orders/revenue/pending/top products/recent) |
| GET/POST/PUT/DELETE | `/merchant/coupons` | Sanctum + merchant.context | `X-Merchant-Id` required | Coupon CRUD (audited create/update/delete) |
| GET | `/merchant/analytics/summary` | Sanctum + merchant.context | `X-Merchant-Id` required | Conversion stats (`days` = 7 \| 30) |
| GET/POST/PUT/PATCH/DELETE | `/merchant/integrations/pixel` | Sanctum + merchant.context | `X-Merchant-Id` required | Meta Pixel settings (token encrypted at rest) |
| GET/POST/PUT/DELETE | `/merchant/shipping/zones` | Sanctum + merchant.context | `X-Merchant-Id` required | Shipping zone CRUD (audited) |
| GET/POST | `/merchant/team` | Sanctum + merchant.context | `X-Merchant-Id` required | List members + pending invites; send invite (mail notification) |
| DELETE | `/merchant/team/invites/{id}` | Sanctum + merchant.context | `X-Merchant-Id` required | Revoke pending invite |
| DELETE | `/merchant/team/members/{userId}` | Sanctum + merchant.context | `X-Merchant-Id` required | Remove member (cannot remove last owner) |
| POST | `/merchant/team/accept` | None | — | Accept invite with `{ token, name?, password? }` |

### Funnel (Merchant) — LIVE

| Method | Path | Auth | Description |
|--------|------|------|-------------|
| GET | `/merchant/funnel-templates` | Sanctum + merchant.context | List active page templates (key, schema) |
| GET | `/merchant/funnel-pages` | Sanctum + merchant.context | List pages (filter: status, store_id, search) |
| POST | `/merchant/funnel-pages` | Sanctum + merchant.context | Create page `{ name, slug?, template_key?, store_id? }` (defaults to first store) |
| GET | `/merchant/funnel-pages/{id}` | Sanctum + merchant.context | Page detail incl. `draft_schema` |
| PUT/PATCH | `/merchant/funnel-pages/{id}` | Sanctum + merchant.context | Update name/slug/`schema` (server-side schema validation) |
| DELETE | `/merchant/funnel-pages/{id}` | Sanctum + merchant.context | Soft delete page |
| POST | `/merchant/funnel-pages/{id}/publish` | Sanctum + merchant.context | Publish: creates immutable `page_versions` snapshot, audited |

### Catalog (Merchant) — LIVE

| Method | Path | Auth | Description |
|--------|------|------|-------------|
| GET | `/merchant/products` | Sanctum + merchant.context | List products (filter: status, search, category_id) |
| POST | `/merchant/products` | Sanctum + merchant.context | Create product + variants + images |
| GET | `/merchant/products/{id}` | Sanctum + merchant.context | Product detail |
| PUT/PATCH | `/merchant/products/{id}` | Sanctum + merchant.context | Update product |
| DELETE | `/merchant/products/{id}` | Sanctum + merchant.context | Soft delete product |
| GET | `/merchant/categories` | Sanctum + merchant.context | List categories (tree) |
| POST | `/merchant/categories` | Sanctum + merchant.context | Create category |
| GET | `/merchant/categories/{id}` | Sanctum + merchant.context | Category detail |
| DELETE | `/merchant/categories/{id}` | Sanctum + merchant.context | Delete category |

### Storefront (public)

| Method | Path | Auth | Resolution | Description |
|--------|------|------|------------|-------------|
| GET | `/store/bootstrap` | store.domain middleware | `Host` → `store_domains` | Store config for renderer |
| GET | `/store/products` | store.domain | — | Active products list |
| GET | `/store/products/{slug}` | store.domain | — | Active product by slug |
| GET | `/store/pages/{slug}` | store.domain | — | Published page JSON (published snapshot only) |
| POST | `/store/orders/cod` | store.domain + throttle (`store.cod`) | — | Place COD order (server computes totals) |
| POST | `/store/checkout` | store.domain + throttle (`store.cod`) | — | Checkout with `payment.method` = `cod` \| `bkash_manual` (TrxID + sender) \| `sslcommerz` (returns `redirect_url`); server recomputes totals; optional `coupon_code`; shipping from zones when configured |
| POST | `/store/events` | store.domain | — | Client analytics events (`page_view`, `add_to_cart`, `initiate_checkout`, `purchase`) |

`GET /store/bootstrap` also returns `payment_methods` (SSLCommerz listed only when credentials are configured) and `pixel.pixel_id` when Meta Pixel is enabled (never exposes access token).

### Webhooks (public, signature-verified) — LIVE

| Method | Path | Verification | Description |
|--------|------|--------------|-------------|
| POST | `/webhooks/payments/sslcommerz` | SSLCommerz `verify_sign` hash (+ validation API when enabled) | IPN: marks payment paid/failed/cancelled, syncs order payment status, auto-confirms paid orders. Idempotent per transaction; invalid signature → 401 + audit log |
| POST | `/webhooks/couriers/{provider}` | HMAC-SHA256 of raw body in `X-Webhook-Signature` against per-provider secret (`steadfast`, `pathao`) | Body `{ tracking_code, status }` → updates shipment, syncs order to shipped/delivered/returned. Idempotent per status; invalid signature → 401 + audit log |

**Demo domain:** `demo-store.localhost` (after seed)

## Planned — Platform

| Method | Path | Description |
|--------|------|-------------|
| POST | `/platform/merchants/{id}/impersonate` | Impersonation (reason + audit) |
| GET | `/platform/activity-logs` | Audit log viewer |

## Planned — Merchant

_All merchant modules from the original Phase 1 plan are now live. See Merchant Admin table above._

## Planned — Storefront

| Method | Path | Description |
|--------|------|-------------|
| POST | `/store/cart` | Add to cart |

## Response envelope

```json
{
  "success": true,
  "message": "OK",
  "data": {}
}
```

Errors: `{ "success": false, "message": "...", "errors": {} }` with HTTP 4xx/5xx.

## Multi-tenant rules

- Never accept `merchant_id` from client body for authorization
- Merchant context from auth membership + optional `X-Merchant-Id` header
- Store context from domain resolution (public) or `X-Store-Id` (merchant API)
