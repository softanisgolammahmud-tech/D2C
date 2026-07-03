# D2C Funnel Commerce SaaS

Multi-tenant D2C eCommerce funnel builder for Facebook/Instagram ad-driven merchants.

## Stack

- **Backend:** Laravel 12 API (PHP 8.2+), Sanctum, Spatie Permission, MySQL
- **Frontend:** React 18 + TypeScript (strict) + Vite + Tailwind
- **Apps:** `admin-super`, `admin-merchant`, `storefront`

## Quick start

### Backend

```bash
cd backend
cp .env.example .env   # configure MySQL: DB_DATABASE=d2c
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

API: `http://localhost:8000/api/v1`

### Frontend

```bash
cd frontend
npm install
npm run dev:merchant   # port 5173
npm run dev:storefront # port 5174
npm run dev:super      # port 5175
```

## Project structure

```
backend/          Laravel API
frontend/         React apps + shared frontend packages
docs/             Architecture & standards (start at docs/README.md)
```

## Documentation

**Start here:** [docs/README.md](docs/README.md) — full index of PRD, ERD, API map, coding standards, security, templates, and build progress.

## Default credentials (after seed)

| Role | Email | Password |
|------|-------|----------|
| Platform Owner | owner@d2c.local | password |
| Merchant Owner | merchant@demo.local | password |
