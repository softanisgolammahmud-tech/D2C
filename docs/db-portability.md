# Database Portability — MySQL → PostgreSQL

## Rules (enforce from every migration)

- [ ] Use Laravel `Schema` builder only — no raw MySQL-specific SQL
- [ ] JSON columns only for: page schema, theme, integration config, attribution snapshots
- [ ] All commerce data in normalized relational tables (3NF)
- [ ] Every tenant table has `merchant_id`; store-scoped tables also have `store_id`
- [ ] Composite indexes: `(merchant_id, id)`, `(store_id, slug)`, etc.
- [ ] Money as `unsignedBigInteger` (minor units / paisa) — never `float`/`decimal` for totals
- [ ] Status columns as `varchar` + PHP backed enums
- [ ] `softDeletes` on merchant-facing entities
- [ ] Reversible `down()` on every migration

## JSON column policy

| Allowed | Not allowed |
|---------|-------------|
| `page_versions.schema` | Product price in JSON |
| `stores.branding` | Order line items in JSON |
| `merchants.settings` | Customer PII in JSON |
| `orders.attribution_snapshot` | Payment state in JSON |

## Migration runbook (Phase 3)

1. Freeze schema; export ERD from `erd.md`
2. Spin PostgreSQL staging; run all migrations
3. Data migration script per domain (merchants → products → orders)
4. Validate row counts + tenant isolation tests
5. Switch connection; run full test suite
6. Update `.env` + deployment docs

## Current engine

- **Dev default:** SQLite (Laravel installer) or MySQL via XAMPP
- **Production target:** MySQL 8 → PostgreSQL 15+
