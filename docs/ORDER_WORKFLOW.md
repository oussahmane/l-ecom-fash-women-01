# Order workflow

## What the customer does

On `/fr/produits/{slug}` or `/ar/produits/{slug}` the server renders the product name, description, gallery, and the starting variant price in the HTML. Livewire updates the selected combination, the wilaya fee, and the total without a second full page load.

The customer chooses an active size and color, a quantity, a deliverable wilaya, an active commune, and enters name, mobile, address, and optional notes. The page shows:

- product subtotal (unit price × quantity)
- delivery fee for the wilaya
- order total
- a clear cash-on-delivery statement

Submitting posts to the application. JavaScript is not required for the final POST to be validated; Livewire's request is still a server request with a CSRF token.

## Server sequence

`App\Actions\Orders\PlaceOrder` is the only writer of new orders.

1. The form request validates shape, lengths, phone, quantity, and required ids.
2. A rate limiter checks the IP and the normalized phone.
3. The idempotency key is compared with existing orders. A match redirects to that order's confirmation page.
4. A short duplicate window does the same for the same phone, variant, and quantity while the earlier order is still `pending_confirmation`.
5. A transaction starts.
6. The product row is loaded with `lockForUpdate` and must be active and not soft-deleted.
7. The variant row is loaded with `lockForUpdate`. It must belong to that product and be active.
8. The wilaya must be deliverable and have a non-null fee. The commune must belong to that wilaya and be active.
9. Money is computed with fixed-point arithmetic:
   - subtotal = variant price × quantity
   - delivery fee = wilaya fee
   - total = subtotal + delivery fee
10. The customer is created or matched on the normalized phone.
11. The next reference is taken from `order_counters` under `lockForUpdate`.
12. The order, the single order item, the initial history row, and the attribution row are inserted.
13. The transaction commits.
14. After commit, the application queues the administrator mail and the Meta `OrderSubmitted` job when those features are enabled.
15. The browser is redirected to `/fr/commande/{access_token}` (or `/ar/...`).

If step 14 fails, the order remains committed. The job records the failure and can be retried. The customer still sees the confirmation page.

```text
Customer form
    -> validate and rate-limit
    -> transaction
         -> lock product, variant, counter
         -> write customer, order, item, history, attribution
    -> commit
    -> queue mail and OrderSubmitted
    -> confirmation page
```

## Confirmation page

The page shows the confirmation message, reference, product name, size, color, quantity, subtotal, delivery fee, total, cash-on-delivery wording, and the sentence that the shop will call to confirm.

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

The admin order view has a print stylesheet. CSV export uses Filament's exporter and includes the reference, customer, phone, product snapshot, variant, quantity, totals, status, and dates. It does not include the access token or Meta secrets.

## Failure behavior

| Failure | Result |
| --- | --- |
| Invalid phone, address, or quantity | 422, nothing is written |
| Inactive product or variant | 422, nothing is written |
| Undeliverable wilaya or commune from another wilaya | 422, nothing is written |
| Duplicate idempotency key | existing confirmation |
| Database error mid-transaction | full rollback |
| Mail or Meta failure after commit | order kept, failure logged, job retried |
