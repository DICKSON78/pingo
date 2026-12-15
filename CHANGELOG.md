# Changelog

## Unreleased

### Fixed

- **Send button on Compose SMS did nothing.** The form chained `transform().post()`, but Inertia's `transform()` returns nothing, so the click threw an error. The same fix applies to Voice Call-outs.
- Tests no longer call the real Textify API when `.env` holds a live key. `phpunit.xml` blanks the key, and every test blocks unexpected HTTP calls.
- The Contacts page search uses the same indexed search as the contact picker.

### Added

- **Billing by SMS part.** A message is charged per part, using the provider's own rules:
  - Plain text: 160 characters for one part, then 153 per part.
  - Any special character (accent or emoji) switches the message to 70 characters for one part, then 63 per part.
  - Compose shows the character count, parts and credits needed as you type.
- **Charges for passcodes and voice.**
  - SMS or WhatsApp OTP: 1 credit, refunded if sending fails.
  - Voice OTP: 5 credits, refunded when the network reports the call as free.
  - Voice call-outs: 5 credits per started 30 seconds of an answered call.
    - A full minute per person is held when the call-out starts.
    - Unused credits come back when it ends.
- **Admin > Channel Pricing.** Admins can change the credit price of each channel. A change applies to the next send.
- **Duplicate-charge protection.** Every charge and refund carries a unique key, so a retried request can never charge or refund twice.
- **Country allow-list.** Customers can text Kenya (+254), Tanzania (+255) and Uganda (+256). Voice is Tanzania only, a provider limit.
- **OTP limits per number.** At most 3 passcodes per number every 10 minutes and 10 per day, per account.
- **Batched sending.** Campaigns go to the provider in batches of up to 500 numbers per request, with these safeguards:
  - Each batch has a retry-safe key.
  - The provider's request rate is respected.
  - Backoff on errors, and a number-by-number retry when one number in a batch is rejected.
- **Delivery reports for customers.**
  - Each recipient shows Delivered, Undelivered or Failed, with a plain-language reason and timestamps.
  - Campaign pages filter by status. Campaign lists show delivered counts.
  - Webhooks are stored, de-duplicated and processed in the background.
  - Reports that arrive early are retried.
- **Contacts at scale.**
  - Compose, Contact lists and Voice call-outs page through contacts on the server.
  - Search waits 300 ms after typing stops and cancels the previous request.
  - "Select all N" covers every contact without loading them into the browser.
  - Pages stay under 500 ms with 50,000 contacts.
- Scheduled jobs:
  - `provider:retry-events`: retries webhook events that failed (every 15 minutes).
  - `messages:reconcile-unconfirmed`: resolves sends the provider never confirmed (hourly).
  - `voice:settle-callouts`: settles finished call-outs (every 10 minutes).

### Changed

- API tokens no longer depend on web sessions. Changes:
  - Scopes.
  - Rotation with a 24-hour grace period.
  - A `pingo_` prefix.
  - `last_used_at` is updated at most once a minute.
- The voice quote returns credits held and credits available, instead of the provider's price in TZS.
- The Compose and Voice pages no longer receive the full contact list.
- The API campaign resources add these fields:
  - Campaigns: `delivered_count`, `undelivered_count`, `segment_count`, `credits_per_recipient`.
  - Recipients: `status_label`, `error_code`, `delivered_at`, `status_updated_at`.

## Migration notes

1. Run `php artisan migrate`. The new migrations are dated 2026-12-15:
   - They add the `channel_rates` and `message_status_events` tables.
   - They add delivery and billing columns.
   - They add indexes.
   - They backfill part counts for existing campaigns.
2. Add the new settings to `.env`, as listed in `.env.example`:
   - `BILLING_METERED`: `false` keeps the old one-credit-per-SMS pricing.
   - `ALLOWED_COUNTRY_CODES`
   - `TEXTIFY_BATCH_SIZE`
   - `TEXTIFY_REQUESTS_PER_MINUTE`
3. Restart queue workers (`php artisan queue:restart`) and make sure the scheduler runs.
4. In the Textify portal, point the webhook URL at `/webhooks/purchase` on your domain (it receives delivery, voice and payment events), and copy the signing secret into `TEXTIFY_WEBHOOK_SECRET`.
5. Existing API tokens keep working; nothing to reissue.
6. **Tell customers before turning on `BILLING_METERED`:**
   - Long messages, and messages with special characters, now cost one credit per part.
   - Passcodes and voice now cost credits.

## Assumptions

- Parts follow the provider's billing rules (153 and 63 characters per part when split), not the GSM 7-bit alphabet.
- Undelivered messages are not refunded, because the provider charges for them.
- Failed sends are refunded.
- A send the provider never confirms is treated as follows:
  - After 12 hours it is marked "awaiting confirmation".
  - After 72 hours without a report it is refunded.
- A call-out the provider reports as `callout_unknown` keeps its credits held until the provider settles it.
- There is no daily spend cap; a customer can spend their whole balance.
- Prices are whole credits.
- Error descriptions live in code (`DeliveryErrors`), not in a table. API tokens reuse Sanctum's table rather than a new `api_tokens` table.
