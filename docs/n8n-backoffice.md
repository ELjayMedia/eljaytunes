# n8n back office: nightly totals, royalties and artist events (TUNES-41)

n8n records EljayTunes' subscription takings in Perfex as one total per rail
each night (AGENCY-143, AGENCY-152; flows in infrastructure PR #73). EljayTunes
answers with sums and counts only. No listener details leave EljayTunes.

The code lives outside BeMusic's vendor folders (`app/Services/Backoffice`,
`app/Http/Controllers/Backoffice`, one route in `AppServiceProvider`), so a
vendor update merged through the vendor branch (TUNES-38) leaves it alone.

SMS (MSQUARED) and email (Resend) are not part of this: they stay in
EljayTunes' own code.

## Switch it on

1. Set `N8N_BACKOFFICE_SECRET` in Coolify (32+ random characters), the same
   value as n8n's EljayTunes signing credential. Without it the route answers 404.
2. In n8n's `backoffice.platforms` table, set `totals_url` for `eljaytunes` to
   `https://<site>/api/v1/eljay/backoffice/daily-totals`.

## Request

`GET /api/v1/eljay/backoffice/daily-totals?date=YYYY-MM-DD`

| Header | Value |
| --- | --- |
| `X-Connect-Platform` | `eljaytunes` |
| `X-Connect-Timestamp` | Unix seconds, within 5 minutes |
| `X-Connect-Signature` | `sha256=` + hex HMAC-SHA256 of `<timestamp>.date=<date>` |

`401` bad signature, `422` bad date, `503` database unavailable.

## Answer

```json
{
  "date": "2026-12-23",
  "currency": "SZL",
  "rails": [{ "rail": "momo", "gross": 95, "count": 2, "fees": 0, "refunds": 0 }],
  "sms_sent": 0,
  "other_currency_records": 0
}
```

Amounts are emalangeni. The day is the Eswatini calendar day (00:00 to 24:00, UTC+2).

- `gross`, `count`: paid invoices raised that day (`invoices.amount_paid`, or the
  plan price when an older invoice has no amount), on the rail of their
  subscription's gateway: Paystack, MoMo, Stripe as `card`, anything else `other`.
- `fees`, `refunds`, `sms_sent`: zero for now. The rails don't report their fees
  to EljayTunes, refunds aren't recorded per invoice, and no SMS is sent yet (TUNES-37).
- `other_currency_records`: paid invoices not in SZL, left out of the sums.

## Monthly royalties statement (AGENCY-153)

`GET /api/v1/eljay/backoffice/royalty-statement?month=YYYY-MM`, signed the same
way as the nightly totals, with `<timestamp>.month=<month>` as the signed text.
n8n asks on the 1st for the month before and records one royalties expense per
artist in Perfex. Switch it on by setting `statement_url` for `eljaytunes` in
n8n's `backoffice.platforms` table to
`https://<site>/api/v1/eljay/backoffice/royalty-statement`.

```json
{
  "month": "2026-12",
  "currency": "SZL",
  "artists": [{ "external_id": "artist-1", "artist_id": 1, "name": "Frans Mkhaliphi", "amount": 13.12, "plays": 3 }],
  "totals": { "subscriber_payments": 50, "artists": 34.99, "platform": 15.01 },
  "subscribers": 2
}
```

How it is worked out (the TUNES-31 rule, `app/Services/Backoffice/RoyaltyStatement.php`):

- Each subscriber's payment for the month: paid SZL invoices, spread over the
  months their plan covers (E70 quarterly = 23.34 + 23.33 + 23.33).
- EljayTunes keeps 30%; the rest goes to the artists that subscriber played that
  month (`track_plays`), by play share. A track with several artists splits each
  play equally. The referring artist (TUNES-27) gets 80% for 12 months.
- A subscriber who played nothing that month leaves the whole payment with EljayTunes.
- Cents left over from rounding stay with EljayTunes, so
  `totals.artists + totals.platform = totals.subscriber_payments`.
- Only per-artist sums leave EljayTunes; no subscriber is named.

## Artist events pushed to n8n

When an artist is added or renamed, EljayTunes queues one `customer.upserted`
event (`external_id` `artist-<id>`, role `artist`, name only) in
`backoffice_outbox`, and `php artisan eljaytunes:backoffice-send` sends what is
due, signed per eljay-connect `docs/platform-events.md`. 2xx is delivered,
401/409/413/422 are given up (see `last_error`), anything else is retried with
backoff (1 minute doubling to 6 hours, 12 tries).

Switch it on:

1. Run the migration (`backoffice_outbox`).
2. Set `N8N_BACKOFFICE_EVENTS_URL` to `https://automate.eljaymedia.com/webhook/backoffice/eljaytunes`
   (with `N8N_BACKOFFICE_SECRET` already set).
3. Add a Coolify scheduled task every 15 minutes: `php artisan eljaytunes:backoffice-send`.

Existing artists are not sent until they are next renamed.

## Not in this part

- `release.submitted` (E150 single / E450 album) and `studio.completed` (E250
  per hour): EljayTunes has no release submission (TUNES-35) or studio booking
  yet, so there is nothing to send. They become `invoice.requested` events once
  those exist.
- Fees, refunds and SMS counts in the nightly totals stay zero until their
  sources exist.
