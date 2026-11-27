# Entity relationship diagram

The diagram shows business entities. Laravel session, cache, and job tables, and the Spatie permission pivot tables, are omitted for readability. Column definitions are in [DATABASE.md](DATABASE.md).

Catalog tables, the order tables through `marketing_events`, and the Phase 4 tables `messages`, `settings`, `activity_logs`, and `notifications` are migrated. `messages` has no foreign key. `settings.updated_by` and `activity_logs.user_id` point at users and become null if that user is removed.

```mermaid
erDiagram
    users ||--o{ order_status_histories : records
    users ||--o{ activity_logs : performs
    users ||--o{ settings : edits
    users ||--o{ notifications : receives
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
- A category soft delete is refused while products remain. The admin moves those products to another category in the same transaction, then soft-deletes the category.
- A published product must keep at least one active variant. Deactivating or deleting that last variant is refused.
- Product images cascade only when the product row itself is removed. The application deletes the file when the image row is deleted. Variant rows use `RESTRICT` on the product and are removed by the application during a force delete, after the product is marked inactive.
- Variant deletion is blocked in the application when any order item references the variant. The foreign key itself is `SET NULL` so a forced maintenance delete cannot erase history.
- Customers and orders use `RESTRICT`. Staff do not delete orders. Customer removal is not a public or routine admin action.
- `order_status_histories` and `activity_logs` are append-only in application code.

## Status and money are not separate entities

Order status is a constrained string on `orders` plus the history table. Prices live on `product_variants` and are copied onto `order_items` and `orders` at purchase time. There is no inventory table.
