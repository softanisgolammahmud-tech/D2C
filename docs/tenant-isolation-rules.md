# Tenant Isolation Rules

## Golden rules

1. **Never** `Model::find($id)` for tenant data — always scope by `merchant_id`
2. **Never** trust `merchant_id` or `store_id` from request body for authorization
3. **Always** resolve tenant from authenticated context or trusted domain mapping
4. **Always** include tenant context in queue jobs and cache keys

## Tenant resolution

### Merchant Admin API

```
Authenticated user → merchant_user pivot → merchant_id
Optional header X-Merchant-Id (must be in user's merchants)
Optional header X-Store-Id (must belong to merchant)
```

Implemented: `App\Http\Middleware\EnsureMerchantContext`

### Storefront API

```
Request Host → store_domains.domain → store_id → merchant_id
```

Implemented: `App\Http\Middleware\ResolveStoreFromDomain`

### Platform API

```
Authenticated platform user (user_type = platform)
No merchant scope unless impersonating (audited)
```

Implemented: `App\Http\Middleware\EnsurePlatformUser`

## Repository pattern (required)

```php
// BAD
Order::find($id);

// GOOD
Order::query()
    ->where('merchant_id', $merchantId)
    ->whereKey($id)
    ->firstOrFail();
```

Use dedicated repositories: `OrderRepository::findForMerchant($merchantId, $id)`

## Cache keys

```
merchant:{merchantId}:dashboard:stats
store:{storeId}:page:{slug}:published
```

Never use generic keys like `orders_count`.

## Queue jobs

Every job handling tenant data MUST carry and rehydrate `merchantId` (and `storeId` if applicable) at execution time.

## Tests (mandatory per module)

- Merchant A cannot read/update Merchant B's orders, products, pages
- Public cannot access draft pages
- Invalid `X-Merchant-Id` returns 403
