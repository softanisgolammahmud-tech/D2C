# RBAC Matrix — Roles & Permissions

## Platform roles

| Permission | owner | admin | support | finance |
|------------|:-----:|:-----:|:-------:|:-------:|
| merchants.read | ✓ | ✓ | ✓ | ✓ |
| merchants.write | ✓ | ✓ | — | — |
| merchants.impersonate | ✓ | — | ✓* | — |
| plans.manage | ✓ | ✓ | — | ✓ |
| templates.manage | ✓ | ✓ | — | — |
| billing.manage | ✓ | — | — | ✓ |
| security.view_logs | ✓ | ✓ | — | — |
| exports.generate | ✓ | ✓ | — | ✓ |

\* Impersonation: reason required, time-bound, full audit (see [audit-log-spec.md](./audit-log-spec.md))

## Merchant roles

| Permission | owner | admin | marketer | order_mgr | support | content | analyst |
|------------|:-----:|:-----:|:--------:|:---------:|:-------:|:-------:|:-------:|
| store.settings | ✓ | ✓ | — | — | — | — | — |
| catalog.products | ✓ | ✓ | ✓ | R | R | — | R |
| funnel.pages.write | ✓ | ✓ | ✓ | — | — | ✓ | R |
| funnel.pages.publish | ✓ | ✓ | ✓ | — | — | ✓ | — |
| orders.read | ✓ | ✓ | R | ✓ | ✓ | — | R |
| orders.update_status | ✓ | ✓ | — | ✓ | ✓ | — | — |
| orders.export | ✓ | ✓ | — | — | — | — | ✓ |
| customers.read | ✓ | ✓ | — | ✓ | ✓ | — | R |
| customers.export | ✓ | — | — | — | — | — | — |
| coupons.manage | ✓ | ✓ | ✓ | — | — | — | — |
| integrations.pixel | ✓ | ✓ | ✓ | — | — | — | — |
| integrations.payment | ✓ | ✓ | — | — | — | — | — |
| team.manage | ✓ | ✓ | — | — | — | — | — |
| billing.manage | ✓ | — | — | — | — | — | — |
| analytics.read | ✓ | ✓ | ✓ | R | — | — | ✓ |

R = read only

## Implementation

- **Spatie Permission** — role ↔ permission mapping
- **Laravel Policies** — resource-level checks (`OrderPolicy`, `ProductPolicy`)
- **Form Request `authorize()`** — must call Policy, never `return true` by default

## Seeded roles (current)

- `platform_owner` — assigned to `owner@d2c.local`
- `merchant_owner` — assigned to `merchant@demo.local`

## Spatie guard

Using `web` guard with Sanctum API tokens. Future: separate `platform` and `merchant` guards if needed.
