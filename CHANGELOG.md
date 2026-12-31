# Changelog

All notable changes to Receivify for OpenCart. Versions follow [semver](https://semver.org).

## 1.5.6 (2026-12-31)

- **Security hardening:** a payment whose reference is a bare order number is ignored, because another shop on the same Receivify account could have made it. Orders paid through this plugin are not affected.

## 1.5.5 (2026-12-26)

- **Security: a paid invoice completes an order only when its price and currency cover the order's current total.** If the total went up after the invoice was made, the order is flagged for review instead.
- A webhook counts as paid only when the invoice in it is itself paid; a forwarded part payment never completes an order (bundled PHP library).

## 1.5.4 (2026-12-03)

- Bundled PHP library updated to Receivify PHP SDK 2.3.0 (adds payment-link and account calls; the extension's checkout and webhook code is unchanged).

## 1.5.3 (2026-12-03)

- Fee Guard (opt-in in your Receivify dashboard): a coin whose network fee is unusually high is left out of the coin picker for a while and comes back by itself. Read from the existing assets answer (`fee_guard.hidden`), no extra request. Never empties the picker, never filters a fixed coin.
- Tested end to end on a running store: OpenCart 3.0.3.9 / PHP 7.4 and 3.0.4.0 / PHP 8.1, installed from the `.ocmod.zip` through Extensions → Installer (checkout, signed webhooks, duplicates, bad signatures, uninstall/reinstall).
- Corrected a code comment about `addOrderHistory()` / `addHistory()` (no behaviour change).

## 1.5.2

- "Receivify payment" on the order: locked fiat total, crypto amount and network, every transaction ID with an explorer link, confirmations and status.

## 1.5.0 / 1.5.1

- After payment on the Receivify page: return to the store automatically after 0–30 seconds, or show a Back to store button only.
- Payout-address status: coins without a payout address are hidden at checkout.
- Settings in plain-words tabs (Connection, Coins, Checkout, Appearance, Advanced).
- Server-side event `receivify/payment_status/after` after each verified webhook.

## 1.4

- Coin categories with a Popular list, picker layouts (grid, list, compact dropdown), appearance settings.
- Debug logging (secrets never logged) and a Test connection button.

## 1.0.0

- Previous GitHub release (hosted checkout, fiat-priced invoices, signed webhooks). See the git history for details.
