# Order workflow

## What the customer does

On `/fr/products/{slug}` or `/ar/products/{slug}` the server renders the product name, description, gallery, and the starting variant price in the HTML. Livewire updates the selected combination, the wilaya fee, and the total without a second full page load. The older `/produits/` path is not used.

The customer chooses an active size and color, a quantity, a deliverable wilaya, an active commune, and enters name, mobile, address, and optional notes. The page shows:

- product subtotal (unit price × quantity)
- delivery fee for the wilaya
- order total
- a clear cash-on-delivery statement

Submitting posts to the application. JavaScript is not required for the final POST to be validated; Livewire's request is still a server request with a CSRF token.

## Server sequence

`App\Actions\Orders\PlaceOrder` is the only writer of new orders.

1. A filled honeypot, or an idempotency key that is not a UUID, is rejected.
2. An existing idempotency key returns that order and does not consume a rate-limit hit.
3. The phone, name, and address are validated. The phone is normalized.
4. A rate limiter checks the IP (5 per minute) and the normalized phone (3 per hour).
5. A transaction starts. It locks the idempotency key again, then the product, variant, and wilaya. The three-minute duplicate window, same phone plus variant plus quantity while still `pending_confirmation`, returns the existing order inside the transaction and does not send a second notification. Deadlocks are retried up to five times.
6. The product row must be active and not soft-deleted.
7. The variant row must belong to that product and be active.
8. The wilaya must be deliverable and have a non-null fee. The commune must belong to that wilaya and be active.
9. Money is computed with fixed-point arithmetic:
   - subtotal = variant price × quantity
   - delivery fee = wilaya fee
   - total = subtotal + delivery fee
10. The customer is created or matched on the normalized phone.
11. The next reference is taken from `order_counters` under `lockForUpdate`.
12. The order, the single order item, the initial history row, the attribution row, and a pending `OrderSubmitted` marketing event are inserted.
13. The transaction commits.
14. After commit, the application queues the administrator mail when `ORDER_NOTIFY_EMAIL` is set, and dispatches `SendMetaConversion`. A failure there is reported and does not roll the order back. The job does not call Meta. It marks the event `skipped` with `consent_denied` until consent exists, or `capi_disabled` when consent is true and the client is still absent.
15. The browser is redirected to `/fr/commande/{access_token}` (or `/ar/...`).

If step 14 fails, the order remains committed and the customer still sees the confirmation page. The queued job does not call Meta in this phase. It marks the stored event skipped.

```text
Customer form
    -> honeypot, then existing idempotency key
    -> validate phone and rate-limit new attempts
    -> transaction
         -> lock product, variant, wilaya, counter
         -> write customer, order, item, history, attribution, OrderSubmitted
    -> commit
    -> queue mail and the skip job
    -> confirmation page
```

## Confirmation page

The page shows the confirmation message, reference, product image when the file is still present, product name, size, color, quantity, unit price, subtotal, delivery fee, total, cash-on-delivery wording, and the sentence that the shop will call to confirm. It does not show the customer name, mobile number, or delivery address.

The token is the capability. The page sets `noindex`. It does not list other orders and does not offer a lookup by phone number.

## Status lifecycle

| Key | French label | Arabic label | Meaning |
| --- | --- | --- | --- |
| pending_confirmation | En attente de confirmation | في انتظار التأكيد | Order stored, shop has not confirmed the call |
| confirmed | Confirmée | مؤكدة | Customer confirmed by phone |
| preparing | En préparation | قيد التحضير | Item is being prepared |
| shipped | Expédiée | تم الشحن | Handed to delivery |
| delivered | Livrée | تم التسليم | Cash collected and order completed |
| cancelled | Annulée | ملغاة | Will not be fulfilled |

Transitions follow [BUSINESS_RULES.md](BUSINESS_RULES.md). `delivered_at` is set when the order becomes delivered and is the date used for revenue. `cancelled_at` is set on cancellation. Earlier milestone timestamps are set the first time the order enters that status and are not cleared by a later corrective transition; the history table is the audit.

## Printing and export

The admin order view has a print stylesheet. CSV export is a header action on the order list. It streams the filtered rows: reference, customer, phone, product snapshot, size, color, quantity, totals, status, and dates. It does not include the access token or Meta secrets. Filament's exporter package is not installed. Internal notes are extra history rows whose previous and new status are the current status.

## Failure behavior

| Failure | Result |
| --- | --- |
| Invalid phone, address, or quantity | 422, nothing is written |
| Inactive product or variant | 422, nothing is written |
| Undeliverable wilaya or commune from another wilaya | 422, nothing is written |
| Duplicate idempotency key | existing confirmation |
| Database error mid-transaction | full rollback |
| Mail or job failure after commit | order kept, failure logged. Meta is not called in this phase |
