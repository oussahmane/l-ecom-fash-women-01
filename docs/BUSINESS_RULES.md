# Business rules

These rules are binding. When a rule and a convenience shortcut disagree, the rule wins.

## Catalog

1. A category can be active or inactive. Inactive categories and their products stay out of public listings.
2. Category names, descriptions, images, slugs, and visibility are edited in the admin. The storefront reads them from the database.
3. A category that still has products is deleted only after those products are reassigned to another category in the same transaction.
4. A product has one category, one shared slug, translated name and description, a gallery, and one or more variants.
5. The same slug is used in French and Arabic URLs so an advertisement does not break when the visitor switches language.
6. A product can be activated only when it has at least one active variant. New products default to inactive.
7. An active product appears in listings and accepts orders. An inactive product is removed from listings and refuses new orders. Existing orders stay readable in the admin.
8. Visiting an inactive or missing product URL returns HTTP 404 with a branded unavailable page and `noindex`. The response is not a redirect to the homepage.
9. Variant prices are independent. The displayed price is the price of the selected active variant.
10. Customers can select only size and color combinations that exist and are active.
11. There is no stock quantity. Staff deactivate a product or a variant when it should stop selling.
12. Product and category rows use soft deletes. Order snapshots remain if the catalog row is later removed.

A variant price below 0.01 DZD is rejected. Public cards show the lowest active variant price. When active prices differ, the card says “À partir de” in French and “ابتداءً من” in Arabic. The product page shows the stored price of the selected active variant. JavaScript does not calculate that price.

Catalog uploads accept JPEG, PNG, and WebP only, up to 4 MB, with a longest edge of 6000 px. A product image also needs a shortest edge of 600 px. The stored filename is random and the file is written under `public/uploads`. PHP GD is not installed, so the file is stored as uploaded. It is not resized, re-encoded, or stripped of metadata.

The order form is on the product page, in French and Arabic. There is no cart and no separate checkout. A wilaya starts with a null fee and `is_deliverable` false. Saving a fee does not turn delivery on. Staff set the fee and the flag separately, and a deliverable wilaya with a null fee is rejected. Communes are created in the admin. No unverified commune list is imported. A filled honeypot is rejected. Repeating an idempotency key returns the original order before the rate limiter runs. `fbc` and `fbp` stay empty until a consent banner exists. Internal notes are history rows, not a column on the order.

## Customers and delivery

13. A customer is identified by a normalized Algerian mobile number in E.164 form (`+213` then 5, 6, or 7, then eight digits).
14. The order form accepts national `0[5-7]XXXXXXXX` and international `+213` / `00213` forms. Fixed lines are not accepted, because confirmation is a call to a mobile phone.
15. Submitting an order creates the customer or updates the existing customer's name and latest address. Previous orders keep their own address snapshots.
16. Algeria has 69 wilayas under law n° 26-06 of 4 April 2026. Wilaya codes are the strings `01` through `69`.
17. The delivery fee and the deliverable flag belong to the wilaya. Communes identify the address and do not carry a separate fee.
18. A wilaya is selectable only when it is marked deliverable and has a fee. A missing fee does not mean free delivery.
19. The commune list shows active communes of the selected wilaya. Until a commune exists, that wilaya cannot complete an order.
20. Currency is DZD. Amounts are stored as `DECIMAL(12,2)`. Calculations use fixed-point arithmetic.

## Orders

21. One order contains exactly one line. The database enforces this with a unique constraint on `order_items.order_id`.
22. Quantity is an integer from 1 to the configured maximum, default 5.
23. The browser never supplies the unit price, delivery fee, or total. The server computes them.
24. Order creation is one database transaction: customer, order, line, initial status history, and attribution.
25. The initial status is `pending_confirmation`.
26. The human reference looks like `CMD-26000123` and is allocated inside the transaction. It is for phone calls. It does not authorize access to the order.
27. The confirmation URL uses a random 64-character token. Guessing a reference or a numeric id returns 404.
28. A hidden idempotency key is stored uniquely. Repeating the same key returns the original order.
29. The same phone, product, variant, and quantity submitted again within three minutes returns the existing pending order.
30. Rate limits apply per IP and per phone. A failed notification or a failed Meta request does not roll back the order.
31. Line snapshots store the product name, size, color label, unit price, quantity, and line total as they were at purchase.
32. Deleting a variant that is already referenced by an order is refused. Staff deactivate it instead. Product foreign keys on the line are nullable so a later hard delete cannot destroy the snapshot text.

## Statuses

33. Allowed forward transitions:

    | From | To |
    | --- | --- |
    | pending_confirmation | confirmed, cancelled |
    | confirmed | preparing, cancelled |
    | preparing | shipped, cancelled |
    | shipped | delivered, cancelled |
    | delivered | none |
    | cancelled | none |

34. Every transition appends an immutable history row with the previous status, the new status, the time, the acting administrator, and an optional note.
35. An owner may record a corrective transition to another status only with a mandatory note and the `orders.correct` permission. The history still records both statuses. Ordinary staff do not see that action.
36. Revenue is the sum of `orders.total` for orders whose status is `delivered`, dated by `delivered_at`. Pending, confirmed, shipped, and cancelled orders are excluded.
37. Dashboard "new orders" means orders currently in `pending_confirmation` inside the selected period, using `created_at`.

## Content and privacy

38. Store name, logo, favicon, contact details, social links, legal pages, SEO defaults, and delivery copy are settings. Seeded text is a placeholder and must be replaced before launch.
39. The contact form stores the message. It does not require an account.
40. The order form does not collect an email address. Customer confirmation is the confirmation page plus the phone call. Administrator email notification is optional and queued.
41. Marketing cookies and any transmission of customer data to Meta wait for an explicit accept action. Rejecting cookies still places the order.
42. Attribution values are trimmed, length-limited, and stored as claims. They are not treated as authenticated campaign proof.

## Languages

43. Public URLs are prefixed with `/fr` or `/ar`. `/` redirects to the saved preference, otherwise French.
44. The preference is stored in a cookie. Administrators can also set their own admin locale.
45. Prices and phone numbers use Western digits in both languages.
46. Interface strings live in `lang/fr` and `lang/ar`. Catalog text lives in JSON translation columns.
