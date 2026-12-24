# n8n back office: nightly totals (TUNES-41)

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

## Not in this part

The monthly royalties statement for n8n (`statement_url`, 70/30 per artist,
AGENCY-153) and the pushed events (artist details, release submitted, studio
booking completed) are the next parts of TUNES-41.
