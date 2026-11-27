# Project requirements

This is the requirements baseline for the commercial build. Detailed rules live in the companion documents linked from the [README](../README.md).

## Product

A premium, mobile-first women's fashion site for Algeria. Visitors arrive mainly from Facebook and Instagram advertisements. Each product page is an advertising landing page with its own order form.

The public site includes:

1. Homepage
2. Shop
3. Category pages
4. Product pages
5. Contact
6. About
7. Privacy policy
8. Terms and conditions
9. Order confirmation
10. Custom 404, including a branded unavailable state for inactive products

The administration includes catalog, orders, customers, messages, delivery zones, settings, and a dashboard whose revenue figure counts delivered orders only.

## Ordering

A customer orders one product variant from that product's page. The server checks that the product is active, that the variant belongs to it, and that the wilaya is deliverable. It reads the price and delivery fee from the database, writes the order, the line snapshot, and the status history in one transaction, then shows a confirmation page addressed by an unguessable token.

Required customer input: full name, mobile phone, wilaya, commune, delivery address, size, color, quantity, and optional notes.

Initial status: Pending Confirmation. The business calls the customer to confirm. Cash on delivery is the only payment method.

## Catalog

Administrators manage categories, products, galleries, and size/color variants with their own prices. Initial categories are Robe, Pantalon, Jupe, Pull, Ensemble, Chemise, and Vest. Those names are seed data, not hardcoded navigation.

There is no stock quantity, reservation, or automatic deduction. Availability is the product's active flag, set by an administrator.

## Languages

French is the default. Arabic uses a real right-to-left layout, Arabic typography, and translated catalog content that administrators can edit.

## Marketing

Meta Pixel in the browser and the Conversions API on the server. `OrderSubmitted` is recorded when a valid order is stored. `Purchase` is recorded only when the order reaches the configured completed status, which defaults to Delivered. `AddToCart` is not used.

Campaign parameters are stored with the order as untrusted attribution.

## Administration and security

Filament is the admin foundation. Staff sign in at `/admin`. There is no public administrator registration. Authorization uses roles and policies. Secrets stay in encrypted storage and out of the public HTML.

## Deployment

The application must run on cPanel shared hosting with PHP-FPM, MariaDB, cron, and HTTPS, without Redis, Docker, or a resident queue worker.

## Out of scope

- Shopping cart and multi-product checkout
- Card payments, Edahabia, CIB, BaridiMob, and other payment gateways
- Inventory quantities and stock deduction
- A separate frontend application or a public API for the storefront
- Microservices, Kubernetes, and Redis

## Acceptance

A requirement is complete only when the behavior exists and the tests in [TESTING.md](TESTING.md) cover it. Placeholder pages, demo widgets, and hardcoded business data do not count.
