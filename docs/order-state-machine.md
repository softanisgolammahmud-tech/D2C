# Order State Machine

## Order status flow

```mermaid
stateDiagram-v2
    [*] --> pending: COD_form_or_checkout
    pending --> pending_call: COD_requires_verification
    pending --> confirmed: auto_or_manual_confirm
    pending_call --> confirmed: call_verified
    pending_call --> cancelled: call_rejected
    pending --> cancelled: merchant_cancel
    confirmed --> processing: packing
    processing --> shipped: courier_handoff
    shipped --> delivered: delivery_complete
    delivered --> returned: return_initiated
    confirmed --> cancelled: stock_issue
    delivered --> [*]
    cancelled --> [*]
    returned --> [*]
```

## Status enum (planned)

| Status | Description |
|--------|-------------|
| `pending` | Order placed, awaiting confirmation |
| `pending_call` | COD — awaiting phone verification |
| `confirmed` | Accepted, ready to pack |
| `processing` | Being packed |
| `shipped` | With courier |
| `delivered` | Delivered to customer |
| `cancelled` | Cancelled |
| `returned` | Return completed |

## Payment status (parallel)

```mermaid
stateDiagram-v2
    [*] --> unpaid: COD_or_pending_gateway
    unpaid --> paid: payment_received
    unpaid --> failed: gateway_failed
    paid --> refunded: refund_issued
    failed --> [*]
    refunded --> [*]
    paid --> [*]
```

| Status | Description |
|--------|-------------|
| `unpaid` | COD pending / online not completed |
| `paid` | Payment confirmed |
| `failed` | Online payment failed |
| `refunded` | Refund processed |
| `partially_refunded` | Phase 2 |

## Payment methods (South Asia)

- `cod` — Cash on Delivery
- `sslcommerz` — Online gateway
- `bkash_manual` — Manual bKash + merchant verify
- `nagad_manual` — Manual Nagad

## Order creation sources

| Source | Flow |
|--------|------|
| `landing_cod` | Landing page COD form |
| `cart_checkout` | Cart → checkout |
| `whatsapp_lead` | Lead converted to order |
| `manual` | Merchant manual entry |

## Server-side rules

- Price, discount, shipping recalculated on create — never trust client totals
- Status transitions validated in `OrderStatusService` — invalid transition throws
- Attribution snapshot stored on order at creation (UTM, fbclid, landing_page_id)

## COD verification (BD)

`pending` → `pending_call` when:
- Merchant setting requires call verify, OR
- Risk score above threshold (new phone, high value)
