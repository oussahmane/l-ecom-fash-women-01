# Entity relationship diagram

The diagram shows business entities. Laravel session, cache, and job tables, and the Spatie permission pivot tables, are omitted for readability. Column definitions are in [DATABASE.md](DATABASE.md).

```mermaid
erDiagram
    users ||--o{ order_status_histories : records
    users ||--o{ activity_logs : performs
    users }o--o{ roles : "via model_has_roles"

    categories ||--o{ products : contains
    products ||--o{ product_images : displays
    products ||--o{ product_variants : offers

    wilayas ||--o{ communes : contains
    wilayas ||--o{ orders : ships_to
    communes ||--o{ orders : localizes

    customers ||--o{ orders : places
    orders ||--|| order_items : contains
    orders ||--o{ order_status_histories : tracks
    orders ||--|| marketing_attributions : records
    orders ||--o{ marketing_events : reports

    products |o--o{ order_items : "snapshotted from"
    product_variants |o--o{ order_items : "snapshotted from"
```

## Cardinality notes

- `orders` to `order_items` is one-to-one. `order_items.order_id` is unique.
- `orders` to `marketing_attributions` is one-to-one.
- `orders` to `marketing_events` is one-to-many, with at most one row per event name.
- `products` and `product_variants` to `order_items` are optional. The line keeps its text and price when the catalog key becomes null.
- `communes` to `orders` uses `ON DELETE SET NULL` for the key only. `commune_name` on the order stays.
- Category and product deletes are soft. The foreign key from products to categories is `RESTRICT` so a hard delete still cannot orphan products.
- Variant deletion is blocked in the application when any order item references the variant. The foreign key itself is `SET NULL` so a forced maintenance delete cannot erase history.
- Customers and orders use `RESTRICT`. Staff do not delete orders. Customer removal is not a public or routine admin action.
- `order_status_histories` and `activity_logs` are append-only in application code.

## Status and money are not separate entities

Order status is a constrained string on `orders` plus the history table. Prices live on `product_variants` and are copied onto `order_items` and `orders` at purchase time. There is no inventory table.
