# Receivify for OpenCart

[![CI](https://github.com/receivify/receivify-opencart/actions/workflows/ci.yml/badge.svg)](https://github.com/receivify/receivify-opencart/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/receivify/receivify-opencart)](https://github.com/receivify/receivify-opencart/releases/latest)
[![License: MIT](https://img.shields.io/badge/license-MIT-a3e635.svg)](LICENSE)

Accept Bitcoin, Ethereum, USDT, USDC and other crypto in your OpenCart store with [Receivify](https://receivify.io).
Customers pay on a hosted checkout, the payment is checked on the blockchain, and the money is forwarded
straight to **your own wallet**, minus a 1% fee. Non-custodial, no ID checks, signed webhooks mark orders paid.

This repository is the full, readable source of the official plugin, so you can audit exactly what runs in your store.

## Requirements

- OpenCart 3.0.x (also loads on 2.3.x)
- PHP 7.4 or newer
- A Receivify account (free) with an API key and webhook secret

## Install

1. Download `receivify-opencart.zip` from the [latest release](https://github.com/receivify/receivify-opencart/releases/latest)
   (or from [receivify.io/plugins/receivify-opencart.zip](https://receivify.io/plugins/receivify-opencart.zip)).
2. Either rename the file to `receivify.ocmod.zip` and upload it in **Extensions → Installer** (OpenCart 3.0.x only accepts names ending in `.ocmod.zip`), or unzip it and copy the contents of `upload/` into your OpenCart root.
3. Go to **Extensions → Extensions → Payments**, install **Receivify**, then **Edit** it.

## Configure

In your Receivify dashboard create an **API key** (Dashboard → API keys) and copy your **webhook secret**
(Dashboard → Webhooks), then paste both into the plugin settings. The webhook URL (`index.php?route=extension/payment/receivify/callback`) is sent with every invoice automatically, so there is nothing to paste.

## Test before going live

1. In the Receivify dashboard open **Webhooks → Send test** and check your store accepts the signed message.
2. Place one small real order at the coin's minimum (a stablecoin on a cheap network costs a few cents in fees),
   pay it from your own wallet, and watch the order move to paid when the webhook lands.

## Support

- Website: https://receivify.io
- Documentation: https://receivify.io/docs
- Terms of service: https://receivify.io/terms
- Integration guide: https://receivify.io/integrations/opencart
- Help: https://receivify.io/support
- Issues with this plugin: [open an issue](https://github.com/receivify/receivify-opencart/issues)

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Security

Please report vulnerabilities privately to **security@receivify.io** (see our
[disclosure policy](https://receivify.io/bug-bounty)). Do not open public issues for security problems.

## License

MIT. See [LICENSE](LICENSE).

---

## Detailed guide

Accept Bitcoin & crypto in OpenCart via Receivify. Non-custodial: funds settle to
your own payout addresses; the store only ever sees a hosted checkout URL and a
signed webhook.

Targets **OpenCart 3.0.x** (also loads on 2.3.x — see *Compatibility* below). Plugin version **1.5.3**.

## How it works

1. At the checkout payment step the customer picks a coin from the ones you
   accept — radio cards with each coin's logo and a small network badge (USDT
   with a Tron or an Ethereum badge) — and clicks **Confirm order**. The
   catalog controller checks the coin is one you enabled, then creates a
   **fiat-priced** invoice
   (`POST /api/v1/invoices` with `amount_fiat` + the order currency) and moves
   the order to your "Awaiting payment" status.
2. The customer is redirected to Receivify's hosted checkout and pays.
3. Receivify POSTs a **signed** webhook to
   `https://yourstore/index.php?route=extension/payment/receivify/callback`.
   The plugin verifies the HMAC, de-duplicates on `(event, sequence)`, and only
   then writes order history.

All HTTP and HMAC work is the shared [PHP SDK](../php-sdk/README.md), vendored at
`system/library/receivify/Receivify.php`. This module contains no HTTP client and
no crypto of its own.

## Install

1. Copy the **contents** of `upload/` over your OpenCart root, so you end up with:

   ```
   admin/controller/extension/payment/receivify.php
   admin/language/en-gb/extension/payment/receivify.php
   admin/view/template/extension/payment/receivify.twig
   catalog/controller/extension/payment/receivify.php
   catalog/language/en-gb/extension/payment/receivify.php
   catalog/model/extension/payment/receivify.php
   catalog/view/theme/default/template/extension/payment/receivify.twig
   system/library/receivify/Receivify.php
   system/library/receivify/ReceivifyCoins.php
   system/library/receivify/ReceivifyDiagnostics.php
   system/library/receivify/coins.php
   catalog/view/javascript/receivify/assets/   (logos, receivify-coins.css, receivify-picker.js)
   ```

   No core files are modified, so there is no OCMOD to apply.

2. Admin → **Extensions → Extensions → Payments** → find **Receivify** → click
   the green **+** (install). This runs `install()`, which creates the
   `oc_receivify_event` table used for webhook de-duplication.

3. Click **Edit**. Since 1.5.1 the settings are split into six tabs inside one
   form (one **Save** saves them all; the page remembers the last tab and opens
   the tab with the first error). Every field has a one-line explanation under
   it; rarely changed fields sit under **More options** at the bottom of a tab.
   - **Connection** — *Accept crypto payments* → Yes, **API key** (`rcv_live_…`,
     dashboard → API keys), **Webhook secret** (`whsec_…`), your read-only
     webhook address, **Test connection**, and a small read-only *Your Receivify
     account* panel (plan and fee, features, payout addresses, webhook health,
     30-day activity; read from `GET /api/v1/account`, cached 5 minutes, with a
     Refresh link; hidden if it cannot be read). More options: *Receivify
     address* (default `https://receivify.io`), *Old webhook secret*.
   - **Coins** — *How customers pick a coin* (they choose, default / always one
     coin) and *Coins you accept* (checkbox grid with logos; default BTC, LTC,
     ETH, USDT (Tron), USDT (Ethereum), USDC (Base), SOL — each needs a payout
     address in Receivify). More options: *The one coin*.
   - **Checkout** — *After paying* (back automatically / button only) and *Wait
     before sending them back* (0–30 seconds, default 3).
   - **Appearance** — coin list style, logos, network badges, highlight colour
     (colour picker + `#rrggbb`). More options: group under headings, custom CSS.
   - **Order handling** — statuses for waiting / paid / not paid in time,
     minimum order total, geo zone. More options: the remaining statuses and the
     position in the payment list. See the mapping table below.
   - **Advanced** — *Keep a troubleshooting log*.

   All setting keys (`payment_receivify_*`) and stored values are unchanged from
   1.5.0, so upgrading keeps your settings.

4. Copy the read-only **Your webhook address** shown on the Connection tab into
   Receivify as a webhook endpoint. (The same URL is also sent as the
   per-invoice `callback_url`, so payments work even before you register an
   account-level endpoint.)

5. Admin → System → Users → User Groups: make sure your group has modify
   permission for `extension/payment/receivify`.

6. In your Receivify dashboard open **Webhooks → Send test** to confirm your store accepts the signed message, then place one small real order at the coin's minimum (a stablecoin on a cheap network costs a few cents in fees) and pay it from your own wallet.

## Accepted coins, logos and upgrading

- The coin list is `system/library/receivify/coins.php`, **generated** by the
  Receivify repo's `scripts/build-plugin-assets.mjs` from the platform's real
  ticker list, filtered to the pairs `POST /api/v1/invoices` accepts. Do not edit
  it by hand; rebuild the zip instead.
- Logos are **bundled** in `catalog/view/javascript/receivify/assets/coins/` and
  `.../chains/` (sources and licences: `public/coins/SOURCES.md` in the repo).
  Your checkout never loads an image from Receivify: no third-party request, no
  privacy leak, works on an offline staging box.
- Restyle the picker with the `--receivify-*` CSS variables in
  `catalog/view/javascript/receivify/assets/receivify-coins.css` (e.g.
  `--receivify-accent`, `--receivify-radius`, `--receivify-coin-columns`).
- The chosen coin is re-checked in `confirm()`: a ticker you did not enable (or,
  in fixed mode, anything but the fixed coin) is refused.
- **Upgrading from 1.2 or earlier:** nothing to do. Until you save the settings
  again, an install with the old single *Settlement coin* keeps behaving as
  *One fixed coin* on that coin. Open the settings, choose *Customer chooses*,
  tick your coins and save.

## Coin categories (1.4)

Every coin carries one primary category: **Stablecoins**, **Bitcoin & payments
coins**, **Ethereum & L2 native**, **DeFi & other tokens**, **Wrapped &
bridged**, **Meme**. A short curated **Popular** list (BTC, ETH, USDT on Tron and
Ethereum, USDC on Base and Ethereum, SOL, LTC) is shown first, instead of in its
own category, so no coin appears twice.

- **Admin:** the Accepted coins grid has a heading per category with **All** /
  **None** buttons (they act on the coins the filter shows), a filter box and a
  live "N / 72 selected" count. The Fixed coin dropdown uses `<optgroup>`s.
- **Checkout:** *Appearance → Group the checkout picker by category* (off by
  default) adds the headings; a search box appears automatically when more than
  8 coins are offered (`receivify-picker.js`, no dependencies).

## Appearance (1.4)

Tab **Appearance** (since 1.5.1 the labels are plainer, e.g. *Coin list style*, *Highlight colour*). The defaults keep the 1.3 look.

| Setting | Values |
|---|---|
| Picker layout | Grid of cards (default), List (one per row), Compact dropdown (`<select>`, with optgroups when grouped) |
| Group the checkout picker by category | off (default) / on |
| Show coin logos / Show network badges | on (default) / off |
| Accent colour | `#rrggbb`, validated; emitted as `--receivify-accent` |
| Custom CSS | printed in a `<style>` with every `<` removed, nested under `#receivify-payment` (CSS nesting) so it only reaches the payment step |

## Debug logging and Test connection (1.4)

Since 1.5.1: *Keep a troubleshooting log* is on the **Advanced** tab, *Test connection* on the **Connection** tab.

- **Debug logging** (off by default) writes invoice creation, webhook receipt,
  duplicates, signature failures and every status decision to
  `system/storage/logs/receivify.log`. The API key, webhook secrets and
  signature header are never logged.
- **Test connection** uses the **saved** settings: it calls
  `GET /api/v1/settings` with your key (shows the account email and display
  currency, or "rejected (401)"), reads the public `GET /api/v1/assets` and lists
  the coins your account can settle now, flags any accepted coin that cannot,
  and checks the webhook secret format (`whsec_` + 32 characters). Needs modify
  permission on the extension; the request carries the admin `user_token`.

## 1.5.3: Fee Guard

If you switch on **Fee Guard** in your Receivify dashboard (Settings, off by default), a coin whose network fee is unusually high is left out of the coin picker for a while and comes back by itself. The plugin reads it from the same assets answer it already uses for payout readiness (`fee_guard.hidden`): no extra request. If every coin would be hidden the full list stays, a fixed coin is never filtered, and a coin that was on the page when a customer opened it can still be paid. An older Receivify server, or an answer older than 15 minutes, changes nothing.

## 1.5.2: payment details on the order

Every order paid with Receivify carries a **Receivify payment** panel:

- **Order total (locked)** — the invoice's own fiat amount and currency, fixed
  when the invoice was created. Never a live conversion.
- **Crypto amount** — amount, symbol and network, e.g. *25.123 USDC on Base*,
  and what was received (with its value at that same locked rate).
- **Transactions** — every incoming payment (partial payments and top-ups add
  more), shortened for display with a **Copy** button and a link to the block
  explorer Receivify returns for that chain (`payments[].explorer_url`; only
  `http`/`https` links are ever printed). Confirmations per transaction.
- **Status**, **paid time**, and an honest **Underpaid: … short** /
  **Overpaid: … extra** line when the amount does not match.

The details are stored on the order from the signed webhook (which now carries
`asset`, `chain`, `decimals`, the locked fiat and `payments[]`), so the order
pages make no API call. Later webhooks refresh them (more confirmations, extra
payments). Repeated webhooks change nothing and add no note: each new
transaction gets exactly one order note, with its explorer link. A webhook from
an older Receivify without `payments` costs one read of the public status
endpoint instead.

Where it appears: **Sales → Orders → (order) → Receivify** tab in the admin
(the extension's `order()` action, which OpenCart shows as a tab), and the
customer's **My Account → Order History → (order)** page, injected by the
event `receivify_order_info` on `catalog/view/account/order_info/after`
(before the *Order History* heading, else before the buttons row; a theme with
neither shows nothing there). Stored in the `receivify_payment` table. Shops
upgrading in place get the table and the event when the extension settings are
saved once (or on reinstall). Transaction notes are order history comments that
keep the current status and do not email the customer. Strings are in the
extension's `en-gb` language files (`text_rcvpay_*`, `text_tx_note`).

## 1.5.0: return delay and payout addresses

- **After payment on the Receivify page** (1.5.1: *After paying*, Checkout tab): *Return to my store
  automatically* after a delay of 0–30 seconds (default 3, what the hosted page
  always did), or *Show a Back to store button only*. Sent on invoice create as
  `return_redirect_seconds` (0 for the button), validated as a whole number and
  clamped to 0–30.
- **Payout addresses.** Receivify refuses to invoice a coin whose network has
  no active payout address (409 `payout_address_missing`). Coins without one are left out of the checkout picker and refused at confirm (`ReceivifyCoins::offered()`, cached in OpenCart's cache); with none ready `getMethod()` hides the payment method. The
  readiness is read from the authenticated `GET /api/v1/assets`
  (`payout_ready`) through `ReceivifyPayoutGate` in the bundled SDK: cached for
  5 minutes; if Receivify is unreachable the last known state is kept for up to
  an hour, then no coin is offered (fail safe). An invoice still refused with
  `payout_address_missing` sends the customer back with "This coin isn't
  available right now, please choose another" and re-reads the state.
  Payout addresses can only be changed in the Receivify dashboard, never from
  the store: the API key lives on the store server and must not be able to
  redirect funds.
- **On-site payment page designs** are a WooCommerce (and plain-php) feature:
  this module always uses Receivify's hosted checkout, so it has no on-site
  page to design.

### Test
1. Set *Return delay* to 10, pay a small order: the hosted paid screen counts
   down 10 s and returns to the store. Choose *Back to store button only*: no
   countdown, just the button. Type 45: it is saved as 30 (or refused).
2. Remove the payout address of one accepted coin's network in the Receivify
   dashboard: within 5 minutes that coin disappears from the checkout picker.
   Remove them all: the payment method is hidden at checkout. Set them again:
   it comes back within 5 minutes.

## Order-status mapping

| Receivify event | Plugin action | Configurable status |
|---|---|---|
| *(invoice created)* | order history comment | **Awaiting payment status** (default: Pending) |
| `invoice.confirming` | comment, no release | **Confirming status** (default: Pending) |
| `invoice.paid`, `invoice.swept`, `sweep.sent` | order marked paid, customer notified | **Paid status** (default: Complete) |
| `invoice.partial`, `invoice.partial_expired` | comment naming received vs expected base units | **Underpaid status** (default: keep the current status) |
| `invoice.expired` | order cancelled | **Expired / cancelled status** (default: Cancelled) |
| `invoice.cancelled` | order cancelled | **Cancelled status** (default: same as expired) |
| `invoice.failed` | order failed | **Failed status** (default: Failed) |
| `test`, `forward.*`, anything unknown | acknowledged with 200, nothing changed | — |

**Never downgraded:** an order already in the Paid status, or in one of
OpenCart's processing / complete statuses (for example shipped), is never moved
back by a later event; the event is recorded as a comment with the current
status. Since 1.4 this also covers `invoice.failed` and the underpaid events.

Unknown event names are deliberately ignored rather than treated as an error:
adding an event name is an additive change to the API.

## Server-side hook (1.6.0)

Payment happens on Receivify's hosted page, so there is no on-site live status.
After each verified webhook updates the order, the extension triggers the
OpenCart event `receivify/payment_status/after` with `(order_id, status, event,
data)`; status is `paid`, `confirming`, `underpaid`, `underpaid_expired`,
`expired`, `cancelled` or `failed`. Register a handler for that trigger with
`model_setting_event->addEvent()` (OpenCart 3) / `addEvent([...])` (OpenCart 4).

## Webhook security

- `X-Receivify-Signature: t=<unix>,v1=<hex>` where
  `v1 = HMAC-SHA256(secret, "<t>.<rawBody>")`.
- The plugin verifies against the **raw** request body (`php://input`) — never
  re-encoded JSON — in constant time, and rejects a timestamp more than 300
  seconds out.
- A failed verification answers **401** and writes nothing.
- **Rotation:** when you rotate the secret, put the new one in *Webhook secret*
  and the old one in *Previous webhook secret*. Receivify signs with the current
  secret, but the previous one stays acceptable until its grace window closes
  (24h by default), so a receiver must accept either. Clear the previous field
  afterwards.

## Idempotency

- **Outbound:** `reference` and `Idempotency-Key` are both
  `oc-<store token>-<order_id>` (token stored under setting code
  `receivify_internal`, which survives saving the settings and uninstalling).
  The store token is random, created once per install and never changed, so two
  shops on one Receivify account (or a reinstalled shop that restarts its order
  numbers) never collide. Webhooks carrying another shop's token are
  acknowledged and ignored; bare references from older invoices still work.
  The API also uses `reference` as a de-duplication key. A customer who
  double-clicks Confirm gets the same invoice, not a second one.
- **Inbound:** every delivery is claimed in `oc_receivify_event` keyed on
  `"<event>:<sequence>"` before anything is written. A retry or a manual replay
  is answered `200 duplicate` and changes nothing. The table survives an
  uninstall on purpose, so a reinstall cannot replay history.

## Compatibility

- Written against **OpenCart 3.0.x** conventions (`payment_receivify_*` setting
  keys, `extension/payment/…` routes, Twig templates).
- `addHistory()` / `addOrderHistory()` is resolved with `method_exists()`, so the
  callback also works on OpenCart 2.3.x. The 2.3 admin UI uses `.tpl` templates
  rather than `.twig` — on 2.3 you would need to rename the two templates and
  convert the Twig syntax.
- OpenCart 4.x uses a different namespace and folder layout entirely
  (`extension/receivify/…`, `Opencart\Catalog\Controller\…`); this module will
  **not** load there without a rewrite.

## Tested

Run end to end on 2026-12-03 against a mocked Receivify API (no real keys, no real
invoices) on **OpenCart 3.0.3.9 / PHP 7.4** and **OpenCart 3.0.4.0 / PHP 8.1**
(MariaDB 10.6), installed from the `.ocmod.zip` through **Extensions → Installer**:

- the installer copies every file (no FTP needed on 3.0.3.x+), and the green **+**
  runs `install()` (event table, payment-details table, order-page event);
- the settings form renders, saves and reloads; **Test connection** reports each check;
- guest checkout shows the coin picker, **Confirm order** creates the invoice
  (`oc-<token>-<order>` reference, `Idempotency-Key`, fiat amount as a string) and
  redirects to the hosted checkout; the order moves to *Pending*;
- a correctly signed `invoice.paid` webhook moves the order to the paid status and
  stores the payment details (shown on the admin order's *Receivify payment* tab);
  a repeat delivery is acknowledged as a duplicate, a bad signature or wrong
  secret is refused with 401, a later `invoice.expired` does not move a paid order
  back, and another shop's reference touches nothing;
- uninstall + reinstall keeps the de-duplication table and the store token;
- every PHP file passes `php -l` on PHP 7.4, 8.0 and 8.3.

Not exercised: OpenCart 2.3.x, multi-store setups, and themes other than the default.

Since 1.4 the PHP files are checked with `php -l` when PHP is available, or with
`scripts/check-php-balance.mjs` (brackets, alternative syntax, strings) when it
is not.

Test on a staging store first: send a test webhook from the dashboard, then take one small real payment before going live.
