# Coding Standards & Production Best Practices

Mandatory for all modules. CI must enforce before merge.

## PHP — PSR-12

- Format with **Laravel Pint**: `./vendor/bin/pint --test`
- `declare(strict_types=1);` in every file under `app/`
- Typed properties and return types on public methods
- One class per file

## SOLID (practical application)

| Principle | Rule |
|-----------|------|
| Single Responsibility | One Action = one use case (`CreateOrderAction`) |
| Open/Closed | Payment/courier via interfaces — new adapter, no core change |
| Liskov | All `PaymentProviderInterface` implementations interchangeable |
| Interface Segregation | Small contracts (`CreatesShipment`, `TracksShipment`) |
| Dependency Inversion | Inject services/actions; bind interfaces in `AppServiceProvider` |

## Service Layer (request flow)

```
HTTP → Middleware → FormRequest → Controller → Action/Service → Repository → API Resource → JSON
```

| Layer | Rule |
|-------|------|
| Controller | Orchestration only; < 15 lines per action |
| FormRequest | All validation + `authorize()` via Policy |
| Action | Single-purpose command |
| Service | Multi-step orchestration (`CheckoutService`) |
| Repository | Tenant-scoped queries only |
| Model | Relationships, casts, scopes — no business logic |
| Policy | All authorization decisions |
| API Resource | Never return raw models |

## Design patterns

Repository, Strategy (payments/couriers), DTO, Factory (tests), Events/Listeners, State Machine (order status), Adapter (external APIs), Registry (builder sections).

## Form Requests

- Every POST/PUT/PATCH has dedicated Form Request
- `authorize()` calls Policy — never `return true` by default
- Custom rules in `app/Rules/` (e.g. `ValidBdPhone`)

## Policies

- One Policy per resource
- Authorization feature tests mandatory (merchant A ≠ merchant B)

## Database

- 3NF for relational data
- JSON only for page schema, theme, config blobs
- Money: `unsignedBigInteger` minor units
- Status: backed PHP enums
- Tenant columns + composite indexes on every tenant table

## TypeScript (frontend)

```json
{
  "compilerOptions": {
    "strict": true,
    "noImplicitAny": true,
    "strictNullChecks": true,
    "noUncheckedIndexedAccess": true
  }
}
```

- Shared types in `packages/shared-types`
- Zod schemas mirror API in `packages/builder-schema`
- No `any` — use `unknown` + guards

## Production checklist

| Area | Tool |
|------|------|
| PHP format | Pint |
| PHP static analysis | PHPStan level 6+ / Larastan |
| JS/TS lint | ESLint + oxlint |
| TS check | `tsc --noEmit` |
| Tests | PHPUnit/Pest + Vitest |
| Security audit | `composer audit`, `npm audit` |

## Git

- Branches: `feat/module-name`
- Commits: `feat(orders): add COD verification state`
- Protected `main`; PR required

See also: [tenant-isolation-rules.md](./tenant-isolation-rules.md), [decisions/001-stack-and-environment.md](./decisions/001-stack-and-environment.md)
