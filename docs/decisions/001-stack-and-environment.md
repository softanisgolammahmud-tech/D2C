# ADR 001: Stack and Environment Choices

**Status:** Accepted  
**Date:** 2026-07-03

## Context

Greenfield D2C funnel SaaS on Windows/XAMPP. Plan targeted PHP 8.3+ and React 18.

## Decision

| Item | Choice | Reason |
|------|--------|--------|
| Backend | Laravel 12 | Latest compatible with local PHP |
| PHP | 8.2.12 (XAMPP) | Available locally; upgrade to 8.3+ later |
| Frontend | React 19 + Vite 8 | Scaffold default from create-vite |
| Database Phase 1 | MySQL 8 (sqlite for quick dev OK) | XAMPP familiarity |
| Database Phase 2 | PostgreSQL | SaaS scale, JSON, optional RLS |
| Auth | Sanctum token API | SPA + future mobile |
| RBAC | Spatie Permission 6.x | PHP 8.2 compatible (v8 needs 8.3) |

## Consequences

- Document PHP 8.2 constraint in README
- Use `spatie/laravel-permission` ^6.25 not ^8
- Plan references to React 18 → treat as React 18+ (19 OK)
- PostgreSQL migration deferred; follow `db-portability.md` from day 1
