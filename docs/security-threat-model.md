# Security Threat Model

## Assets to protect

- Merchant business data (orders, revenue, customers)
- Customer PII (name, phone, address)
- Payment/courier integration secrets
- Meta Pixel / CAPI tokens
- Platform admin access

## Threat categories

| ID | Threat | Impact | MVP control |
|----|--------|--------|-------------|
| T1 | Cross-tenant IDOR | Critical | Tenant-scoped queries + Policies + tests |
| T2 | Privilege escalation | High | RBAC + Policy per resource |
| T3 | Stolen admin token | Critical | MFA (platform), short sessions |
| T4 | COD order spam | Medium | Rate limits, honeypot, velocity checks |
| T5 | Price tampering in request | High | Server-side price recalculation |
| T6 | Fake payment webhook | Critical | Signature verify + idempotency |
| T7 | XSS via landing content | High | Sanitize rich text; no arbitrary HTML in MVP |
| T8 | Secret leakage in logs/UI | High | Encrypt at rest; mask in UI |
| T9 | Impersonation abuse | High | Reason + audit + timeout |
| T10 | Export data exfiltration | High | Separate permission + audit |

## Attack surfaces

1. **Merchant Admin API** — authenticated, tenant-scoped
2. **Platform Admin API** — MFA required, audited
3. **Storefront API** — public, rate-limited
4. **Webhooks** — signature-only, no session auth
5. **Builder content** — stored XSS risk on render

## OWASP ASVS target

**Level 2** baseline for MVP.

## MVP security checklist

- [x] Tenant middleware (`EnsureMerchantContext`, `ResolveStoreFromDomain`)
- [x] Separate platform vs merchant user types
- [ ] Policies on all resources
- [x] MFA for platform users
- [x] Rate limiting on auth + order endpoints
- [x] Webhook signature verification
- [x] Audit log table + critical event logging
- [ ] Cross-tenant feature tests
- [x] CSP headers (API responses via `SecurityHeadersMiddleware`)
- [x] CORS via `CORS_ALLOWED_ORIGINS`
- [ ] Honeypot on storefront order forms (T4)
- [ ] Platform impersonation controls — reason + audit + timeout (T9)

## Related docs

- [tenant-isolation-rules.md](./tenant-isolation-rules.md)
- [rbac-matrix.md](./rbac-matrix.md)
- [audit-log-spec.md](./audit-log-spec.md)
