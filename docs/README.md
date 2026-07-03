# D2C Funnel SaaS — Documentation Index

Read these in order when onboarding or starting a build session.

| # | Document | Purpose | Status |
|---|----------|---------|--------|
| 1 | [PRD.md](./PRD.md) | Product requirements, roles, MVP scope | Done |
| 2 | [erd.md](./erd.md) | Database schema, relationships, 3NF rules | Done |
| 3 | [api-map.md](./api-map.md) | REST API endpoints (live + planned) | Done |
| 4 | [page-schema-spec.md](./page-schema-spec.md) | Landing page JSON builder contract | Done |
| 5 | [rbac-matrix.md](./rbac-matrix.md) | Platform + merchant roles & permissions | Done |
| 6 | [security-threat-model.md](./security-threat-model.md) | Threats, controls, MVP security | Done |
| 7 | [tenant-isolation-rules.md](./tenant-isolation-rules.md) | Multi-tenant data access rules | Done |
| 8 | [audit-log-spec.md](./audit-log-spec.md) | What to audit and when | Done |
| 9 | [order-state-machine.md](./order-state-machine.md) | Order/payment/shipment states | Done |
| 10 | [template-inventory.md](./template-inventory.md) | 20 landing page templates | Done |
| 11 | [coding-standards.md](./coding-standards.md) | PSR-12, SOLID, Service Layer, strict TS | Done |
| 12 | [ai-master-context.md](./ai-master-context.md) | AI prompt pack for module builds | Done |
| 13 | [db-portability.md](./db-portability.md) | MySQL → PostgreSQL migration checklist | Done |
| 14 | [BUILD_PROGRESS.md](./BUILD_PROGRESS.md) | Live build status (update each session) | Living doc |
| 15 | [decisions/](./decisions/) | Architecture Decision Records (ADR) | Done |

## Master plan

Full strategic plan: `.cursor/plans/d2c_funnel_saas_plan_5c70d471.plan.md`

## Quick commands

```bash
# Backend
cd backend && php artisan migrate && php artisan db:seed && php artisan serve

# Frontend
cd .. && npm install && npm run dev:merchant
```

## Sync rule

After every build session, update **BUILD_PROGRESS.md** and plan todos so plan ↔ code ↔ docs stay aligned.
