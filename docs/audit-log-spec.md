# Audit Log Specification

## Purpose

Tamper-evident record of sensitive actions for platform compliance, support accountability, and merchant trust.

## Table: `activity_logs` (planned)

| Column | Type | Notes |
|--------|------|-------|
| id | bigint | PK |
| actor_type | string | platform_user, merchant_user, system |
| actor_id | bigint | nullable for system |
| merchant_id | bigint | nullable for platform-only actions |
| action | string | e.g. `merchant.impersonate.start` |
| subject_type | string | morph |
| subject_id | bigint | morph |
| metadata | json | reason, IP, changes (sanitized) |
| ip_address | string | |
| user_agent | string | |
| created_at | timestamp | |

## Events to log (MVP+)

### Platform

- `platform.auth.login` / `login.failed`
- `platform.merchant.create` / `suspend` / `delete`
- `platform.merchant.impersonate.start` / `end` (reason required)
- `platform.plan.update`
- `platform.template.publish`
- `platform.export.request` / `download`

### Merchant

- `merchant.auth.login` / `login.failed`
- `merchant.team.invite` / `role.change` / `remove`
- `merchant.page.publish` / `unpublish`
- `merchant.order.status.change`
- `merchant.integration.secret.rotate`
- `merchant.export.request`

## Never log

- Passwords, OTPs, full API secrets
- Full payment card data
- Raw webhook payloads with secrets (store sanitized copy)

## Impersonation requirements

- Mandatory `reason` string (min 10 chars)
- Session max 30 minutes
- Visible banner in merchant UI
- Log entry visible to merchant owner (optional Phase 2)

## Retention

- Platform logs: 12 months minimum
- Merchant action logs: 6 months
- Export/download links: expire in 15 minutes
