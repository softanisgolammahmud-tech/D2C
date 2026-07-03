# Entity Relationship Diagram (ERD)

## Implemented (Session 1)

```mermaid
erDiagram
    users ||--o{ merchant_user : has
    merchants ||--o{ merchant_user : has
    merchants ||--o{ stores : owns
    merchants ||--o{ subscriptions : has
    plans ||--o{ subscriptions : includes
    stores ||--o{ store_domains : has

    users {
        bigint id PK
        string name
        string email UK
        string user_type
        string phone
        timestamp last_login_at
    }

    merchants {
        bigint id PK
        string name
        string slug UK
        string status
        string currency
        json settings
        timestamp onboarded_at
    }

    stores {
        bigint id PK
        bigint merchant_id FK
        string name
        string slug
        string status
        json branding
    }

    store_domains {
        bigint id PK
        bigint store_id FK
        string domain UK
        boolean is_primary
        boolean is_verified
    }

    plans {
        bigint id PK
        string slug UK
        bigint price_minor
        json features
    }

    subscriptions {
        bigint id PK
        bigint merchant_id FK
        bigint plan_id FK
        string status
    }
```

## Planned (Phase 1–2) — normalized 3NF

```mermaid
erDiagram
    merchants ||--o{ products : has
    merchants ||--o{ orders : has
    merchants ||--o{ customers : has
    stores ||--o{ funnel_pages : hosts
    products ||--o{ product_variants : has
    products }o--o{ categories : in
    orders ||--o{ order_items : contains
    orders ||--o| payments : has
    orders ||--o| shipments : has
    customers ||--o{ orders : places
    funnel_pages ||--o{ page_versions : versions
    coupons }o--o{ products : applies_to

    products {
        bigint id PK
        bigint merchant_id FK
        string title
        bigint price_minor
        string status
    }

    product_variants {
        bigint id PK
        bigint product_id FK
        string sku UK
        bigint price_minor
        int stock_qty
    }

    orders {
        bigint id PK
        bigint merchant_id FK
        bigint store_id FK
        bigint customer_id FK
        string status
        bigint total_minor
        json attribution_snapshot
    }

    funnel_pages {
        bigint id PK
        bigint store_id FK
        string slug
        string template_key
    }

    page_versions {
        bigint id PK
        bigint funnel_page_id FK
        json schema
        string status
    }
```

## Index strategy

| Table | Index |
|-------|-------|
| All tenant tables | `(merchant_id, id)` |
| stores | `(merchant_id, slug)` UNIQUE |
| store_domains | `domain` UNIQUE |
| products | `(merchant_id, status)` |
| orders | `(merchant_id, status, created_at)` |
| customers | `(merchant_id, phone)` |
| funnel_pages | `(store_id, slug)` |

## JSON exceptions (not relational)

- `page_versions.schema` — builder sections
- `stores.branding`, `merchants.settings`
- `orders.attribution_snapshot` — UTM, fbclid at order time

See [db-portability.md](./db-portability.md).
