# Meta Pixel and Conversions API

Sources checked on 27 November 2026:

- Meta Pixel reference, including standard events and `trackCustom`: `https://developers.facebook.com/docs/meta-pixel/reference`
- Conversions API parameters, Graph API v25.0: `https://developers.facebook.com/docs/marketing-api/conversions-api/parameters/v25.0`
- Marketing API currency list, which includes `DZD` with offset 100

The Graph version is a setting, `meta.graph_version`, default `v25.0`. The endpoint is the documented one:

```text
POST https://graph.facebook.com/{version}/{pixel-id}/events
```

The access token is sent as the `access_token` query parameter from the queued job only. It is read from the encrypted settings column and is never rendered in HTML, logs, or the `marketing_events.payload` column.

## Event map

| Moment | Browser | Server | Event name | Notes |
| --- | --- | --- | --- | --- |
| Any consented page | yes | no | `PageView` | Pixel page view |
| Active product page | yes | no | `ViewContent` | `content_ids`, `content_type=product`, `content_name`, `value`, `currency=DZD` |
| Contact form stored | yes | no | `Contact` | after a successful store, when consent was granted |
| Order committed | yes, on the confirmation page | yes | `OrderSubmitted` | custom event, same `event_id` on both sides |
| Status reaches the configured purchase status | no | yes | `Purchase` | standard event |

`AddToCart` and `InitiateCheckout` are not sent. There is no cart and no separate checkout.

`Purchase` is not sent when the customer submits the form. Meta's generic guide attaches `Purchase` to a thank-you page. This business defines a completed purchase separately, because cash is collected on delivery and the order can still be cancelled. The default purchase status is `delivered`. An owner can change `meta.purchase_status` to another lifecycle status without a code change. `pending_confirmation` is not an allowed value for that setting.

`Purchase` happens in the admin, after the customer has left. It is server-only. Deduplication against a browser pixel does not apply to it. Deduplication is the unique `(order_id, event_name)` row and a stable `event_id`.

`OrderSubmitted` uses one `event_id` of the form `OrderSubmitted:{reference}` in both channels. The browser call is `fbq('trackCustom', 'OrderSubmitted', params, { eventID })`. The server field is `event_id`. Meta deduplicates matching `event_name` + `event_id` pairs that arrive within the window described in their deduplication documentation.

## Browser payload

`ViewContent` and `OrderSubmitted` send:

- `content_ids`: the variant id as a string
- `content_type`: `product`
- `content_name`: product name in the page locale
- `value`: decimal major units, such as `3500.00`, produced from the decimal string
- `currency`: `DZD`
- `contents`: `[{ id, quantity }]` on `OrderSubmitted`

The value is never read from a form field.

## Server payload

Website events include the parameters Meta marks as required for website sources:

- `event_name`
- `event_time` (Unix seconds)
- `action_source`: `website`
- `event_source_url`
- `user_data.client_user_agent`
- `user_data.client_ip_address` when available

Also sent when present:

- `event_id`
- `user_data.ph`, `fn`, `ln`, `ct`, `country`, each SHA-256 hashed after normalization
- `user_data.fbc` and `user_data.fbp` unhashed
- `custom_data.currency`, `value`, `content_ids`, `content_type`, `contents`, `order_id` (the human reference)
- `test_event_code` only when the test-code setting is non-empty

Phone normalization before hashing follows Meta's customer-information rules: digits only, country code included (`213...`), no leading zeros after the country code. Name parts are trimmed and lowercased. Country is `dz`. The hasher lives in `App\Services\Marketing\MetaUserDataHasher`. The HTTP client lives in `App\Services\Marketing\MetaConversionsClient`.

## Consent

A banner offers Accept and Reject with neither choice preselected. Until the visitor accepts:

- the Pixel script is not loaded
- `_fbc` and `_fbp` are not read
- Conversions API jobs are stored as `skipped` with reason `consent_denied`

UTM parameters and `fbclid` are still stored on the order as first-party attribution for the shop's own reporting. They are sent to Meta only when consent was granted and CAPI is enabled.

Consent is snapshotted on `marketing_attributions` at order time. The later `Purchase` event uses that snapshot. A delivery that happens weeks later does not look for a new browser cookie.

Both the Pixel ID and `meta.capi_enabled` ship empty and false. Saving a token does not by itself turn sending on.

This is the privacy-safe reading of the requirement to respect consent. It will under-count visitors who reject cookies. That under-count is preferable to sending phone numbers to Meta without a choice. Algerian law n° 18-07 may impose further duties, including a declaration to the national authority. The shop owner should confirm that with their counsel before enabling CAPI.

## Queue and retries

`App\Jobs\Marketing\SendMetaConversion` is queued on the database connection after the order transaction commits. The job writes `pending` first, then sends. A unique event row means a second dispatch is a no-op.

On HTTP failure or a Meta error response the job releases itself with backoff, up to five attempts, then marks the row `failed` and logs the Meta error message without the token. `failed_jobs` keeps Laravel's own failure record. None of these paths throw back into order placement.

## Attribution capture

On the first storefront request the application keeps a session record of:

- `utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `utm_term`
- `fbclid`
- landing URL, truncated to 500 characters
- referrer, truncated to 500 characters

Values are trimmed and stripped of control characters. Existing session attribution is kept (first touch) for 30 days via the session lifetime configuration used for guests. At order time the record is copied onto `marketing_attributions`. `fbc` and `fbp` are copied only when consent is true.

The landing URL stored for our database drops the fragment and is not passed back into HTML without escaping.
