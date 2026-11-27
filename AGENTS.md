# Project agent guide

This is a commercial women's fashion store. Before changing behavior, read:

- [docs/DEVELOPMENT_PROGRESS.md](docs/DEVELOPMENT_PROGRESS.md)
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)
- [docs/BUSINESS_RULES.md](docs/BUSINESS_RULES.md)

Do not install Laravel Boost. The approved stack is the one locked in `composer.json` and described in the architecture document.

Continue the current phase in the progress log. Do not describe a feature as complete until its tests exist and pass.

Rules that later changes must keep:

- Orders are placed on the product page. There is no cart and no online payment.
- There is no inventory.
- Prices and delivery fees are calculated on the server from database decimals.
- `Purchase` is not sent when the customer only submits the order.
- Customers are not given accounts, and staff registration is not public.
