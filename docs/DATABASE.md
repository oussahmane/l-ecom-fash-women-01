# Database

Engine: MariaDB 10.11 or newer, InnoDB, `utf8mb4_unicode_ci`. All schema changes are Laravel migrations. Monetary columns are `DECIMAL(12,2)`. Translated catalog and page fields are JSON objects `{"fr": "...", "ar": "..."}`.

Framework tables already created by the Laravel skeleton: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`. Spatie permission tables are published and migrated with the application: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.

Tests use SQLite in memory. SQL written for this schema must stay valid on both SQLite and MariaDB 10.11.

Phase 2 migrated `categories`, `products`, `product_images`, and `product_variants` onto `ecom_fash_wom_db_01`. Phase 3 added `wilayas`, `communes`, `customers`, `order_counters`, `orders`, `order_items`, `order_status_histories`, `marketing_attributions`, and `marketing_events`. Phase 4 added `messages`, `settings`, `activity_logs`, and the Laravel `notifications` table. Each phase used a new migration. Do not drop or rebuild a migrated table to add a later one.

## users

Administrators only.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| name | varchar(255) | |
| email | varchar(255) | unique |
| email_verified_at | timestamp | nullable |
| password | varchar(255) | hashed |
| locale | char(2) | default `fr` |
| is_active | boolean | default true |
| last_login_at | timestamp | nullable |
| remember_token | varchar(100) | nullable |
| timestamps | | |

## categories

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| slug | varchar(160) | unique |
| name | json | translated |
| description | json | nullable, translated |
| seo_title | json | nullable |
| seo_description | json | nullable |
| image_path | varchar(255) | nullable |
| is_active | boolean | default true |
| sort_order | unsigned int | default 0 |
| timestamps | | |
| deleted_at | timestamp | soft delete |

Index: `(is_active, sort_order)`.

## products

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| category_id | bigint | FK `categories.id`, restrict on delete |
| slug | varchar(160) | unique |
| name | json | translated |
| description | json | translated |
| seo_title | json | nullable |
| seo_description | json | nullable |
| is_active | boolean | default false |
| is_featured | boolean | default false |
| is_new_arrival | boolean | default false |
| sort_order | unsigned int | default 0 |
| timestamps | | |
| deleted_at | timestamp | soft delete |

Indexes: `(category_id, is_active)`, `(is_featured, is_active)`, `(is_new_arrival, is_active)`.

## product_images

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| product_id | bigint | FK cascade on delete |
| path | varchar(255) | random filename under `public/uploads` |
| alt | json | nullable, translated |
| width | unsigned smallint | nullable |
| height | unsigned smallint | nullable |
| size_bytes | unsigned int | |
| sort_order | unsigned int | default 0 |
| is_primary | boolean | default false |
| timestamps | | |

Index: `(product_id, sort_order)`.

## product_variants

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| product_id | bigint | FK restrict on delete |
| size | varchar(32) | as entered, for example `S` or `38` |
| color_code | varchar(32) | stable key, for example `black` |
| color_label | json | translated label |
| color_hex | char(7) | nullable swatch |
| sku | varchar(64) | nullable, unique |
| price | decimal(12,2) | |
| is_active | boolean | default true |
| timestamps | | |

Unique: `(product_id, size, color_code)`.

Deletion, as implemented:

- Soft-deleting a category is refused while any product, including a trashed product, still points at it. `ReassignCategoryProducts` moves those products and then soft-deletes the category in one transaction.
- Soft-deleting a product keeps its images and variants. Public queries exclude trashed products.
- Force-deleting a product removes image rows and their files, marks the product inactive, then deletes variants so the last-active-variant guard does not block the removal. The admin does not offer force delete.
- `product_images.product_id` cascades only if the product row is removed by the database. `product_variants.product_id` is `RESTRICT`.
- A published product cannot lose its last active variant. The application refuses that update or delete.

## wilayas

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| code | char(2) | unique, `01`–`69` |
| name | json | translated |
| delivery_fee | decimal(12,2) | nullable until the shop sets it |
| delivery_note | json | nullable, translated |
| is_deliverable | boolean | default false |
| sort_order | unsigned smallint | official code order |
| timestamps | | |

## communes

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| wilaya_id | bigint | FK restrict on delete |
| slug | varchar(160) | |
| name | json | translated |
| is_active | boolean | default true |
| timestamps | | |

Unique: `(wilaya_id, slug)`.

## customers

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| full_name | varchar(160) | latest name |
| phone | varchar(20) | unique E.164 |
| wilaya_id | bigint | nullable FK, latest address |
| commune_id | bigint | nullable FK, null on delete |
| address | varchar(500) | nullable, latest address |
| notes | text | nullable, internal |
| locale | char(2) | |
| timestamps | | |

## order_counters

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| year | smallint | unique |
| current_value | unsigned int | locked during allocation |

## orders

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| reference | varchar(32) | unique, human reference |
| access_token | char(64) | unique, confirmation URL |
| idempotency_key | char(36) | unique |
| customer_id | bigint | FK restrict on delete |
| status | enum | one of the six lifecycle keys |
| payment_method | enum | `cod` only |
| wilaya_id | bigint | FK restrict |
| commune_id | bigint | nullable FK, null on delete |
| customer_name | varchar(160) | snapshot |
| customer_phone | varchar(20) | snapshot |
| wilaya_name | varchar(120) | snapshot in the order locale |
| commune_name | varchar(120) | snapshot |
| delivery_address | varchar(500) | snapshot |
| customer_note | text | nullable |
| locale | char(2) | |
| currency | char(3) | default `DZD` |
| subtotal | decimal(12,2) | |
| delivery_fee | decimal(12,2) | |
| total | decimal(12,2) | |
| confirmed_at | timestamp | nullable |
| preparing_at | timestamp | nullable |
| shipped_at | timestamp | nullable |
| delivered_at | timestamp | nullable, revenue date |
| cancelled_at | timestamp | nullable |
| timestamps | | |

Indexes: `(status, created_at)`, `(customer_id)`, `(customer_phone)`, `(delivered_at)`.

This Laravel version has no `Blueprint::check()`. Status and payment method are enums, so MariaDB rejects any other value. SQLite stores the same columns as `varchar` with an inline check. There is no separate `orders_status_check` constraint name.

## order_items

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| order_id | bigint | unique FK cascade |
| product_id | bigint | nullable FK, null on delete |
| product_variant_id | bigint | nullable FK, null on delete |
| product_name | varchar(180) | snapshot |
| size | varchar(32) | snapshot |
| color_label | varchar(80) | snapshot |
| unit_price | decimal(12,2) | snapshot |
| quantity | unsigned smallint | |
| line_total | decimal(12,2) | snapshot |
| timestamps | | |

The unique `order_id` is deliberate. One order has one line.

## order_status_histories

Append-only. The application does not update or delete these rows.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| order_id | bigint | FK cascade |
| from_status | varchar(32) | nullable for the first row |
| to_status | varchar(32) | |
| user_id | bigint | nullable FK, null on delete |
| note | text | nullable |
| created_at | timestamp | |

## messages

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| name | varchar(120) | |
| phone | varchar(32) | nullable |
| email | varchar(255) | nullable |
| subject | varchar(160) | nullable |
| body | text | |
| preferred_contact | varchar(16) | nullable, `phone` or `email` |
| status | varchar(16) | `unread`, `read`, `archived` |
| locale | char(2) | |
| ip_address | varchar(45) | nullable |
| user_agent | varchar(255) | nullable |
| read_at | timestamp | nullable |
| archived_at | timestamp | nullable |
| timestamps | | |

At least one of phone or email is required. A phone, when present, must be an Algerian mobile. Index: `(status, created_at)`. Messages are not deleted by the inbox. `preferred_contact` and `archived_at` are stored so the desk can see how the sender asked to be reached and when a message was archived.

## settings

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| group | varchar(64) | index |
| key | varchar(128) | unique |
| value | json | nullable public value |
| secret | text | nullable, encrypted cast |
| updated_by | bigint | nullable FK users |
| timestamps | | |

Groups in use: `general`, `contact`, `social`, `seo`, `pages`, `meta`, `brand`. Public text is stored as JSON `{"text": "..."}`. An empty field stores `value` null.

`ORDER_MAX_QUANTITY` and `ORDER_NOTIFY_EMAIL` stay in environment configuration. Currency stays DZD and is not a saved setting. The Meta access token is stored in `secret` with Laravel's encrypted cast. `value` stays null for that row. A blank token field does not erase a stored token.

`store.public-settings` caches public rows for one hour as key to text. Secret rows are omitted. The cache is forgotten when a setting is saved. The Pixel ID is a public value and is not sent anywhere in this phase.

## marketing_attributions

One row per order.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| order_id | bigint | unique FK cascade |
| utm_source | varchar(100) | nullable |
| utm_medium | varchar(100) | nullable |
| utm_campaign | varchar(150) | nullable |
| utm_content | varchar(150) | nullable |
| utm_term | varchar(150) | nullable |
| fbclid | varchar(255) | nullable |
| fbc | varchar(255) | nullable, only after consent |
| fbp | varchar(255) | nullable, only after consent |
| landing_url | varchar(500) | nullable |
| referrer | varchar(500) | nullable |
| marketing_consent | boolean | default false |
| consented_at | timestamp | nullable |
| captured_at | timestamp | |
| timestamps | | |

## marketing_events

Server-side Meta send log and deduplication record.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| order_id | bigint | nullable FK |
| event_name | varchar(64) | `OrderSubmitted` or `Purchase` |
| event_id | varchar(80) | unique |
| status | varchar(16) | `pending`, `sent`, `failed`, `skipped` |
| skip_reason | varchar(64) | nullable |
| payload | json | hashed customer data only, no access token |
| response | json | nullable |
| attempts | unsigned tinyint | default 0 |
| sent_at | timestamp | nullable |
| last_error | text | nullable |
| timestamps | | |

Unique: `(order_id, event_name)`.

## activity_logs

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | primary key |
| user_id | bigint | nullable FK |
| log_name | varchar(64) | index |
| description | varchar(255) | |
| subject_type | varchar(255) | nullable |
| subject_id | bigint | nullable |
| properties | json | nullable |
| created_at | timestamp | |

Index: `(subject_type, subject_id)`. There is no `updated_at`. The panel can list these rows and cannot edit or delete them. Properties omit passwords, tokens, message bodies, and customer phone numbers.

## notifications

Laravel's database notification table. `id` is a UUID. `data` holds a title and an admin URL. Order alerts include the reference and omit the customer phone. The table is written after the order or message commits. A notification failure does not roll back that record.

## Relationship summary

- A category has many products. A product belongs to one category.
- A product has many images and many variants.
- A wilaya has many communes and many orders.
- A customer has many orders. An order has exactly one item.
- An order has many status history rows, one attribution, and up to two marketing events.
- Order item product and variant keys are nullable so snapshot text survives catalog removal.
- Users record status history and activity. They are not customers.

## Query rules

- Public catalog cards eager-load the primary image and category, and select the minimum and maximum active variant price. They do not load every image.
- Product pages eager-load the gallery, the category, and the active variants. The variant picker reads the selected price from `product_variants` on each change.
- Shop pages paginate 12 products. Homepage featured and new-arrival blocks load at most 8 each.
- The active category list is cached for one hour under `catalog.active-categories` as a list of ids, then loaded in that order. The cache is configured to refuse arbitrary objects, so model instances are not stored. The key is forgotten when a category is saved, deleted, or restored.
- Dashboard aggregates filter on indexed status and date columns.
- Settings and the active category list are cached and cleared when an administrator saves them.
