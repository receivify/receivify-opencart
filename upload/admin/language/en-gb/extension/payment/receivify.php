<?php
// Receivify for OpenCart — admin language (en-gb)
// Every label, help line, tab name and error on the settings page lives here,
// so the page can be translated by copying this file to another language folder.

// Heading
$_['heading_title']                   = 'Receivify (Bitcoin &amp; crypto)';

// Tabs (1.5.1: one tab per task)
$_['tab_connection']                  = 'Connection';
$_['tab_coins']                       = 'Coins';
$_['tab_checkout']                    = 'Checkout';
$_['tab_appearance']                  = 'Appearance';
$_['tab_orders']                      = 'Order handling';
$_['tab_advanced']                    = 'Advanced';
// Older tab names, kept for translations that still use them.
$_['tab_general']                     = 'General';
$_['tab_status']                      = 'Order statuses';

// Text
$_['text_extension']                  = 'Extensions';
$_['text_success']                    = 'Saved. Your Receivify settings are now in use.';
$_['text_edit']                       = 'Receivify settings';
$_['text_receivify']                  = '<a href="https://receivify.io" target="_blank">Receivify</a>';
$_['text_all_zones']                  = 'Everywhere (all zones)';
$_['text_more_options']               = 'More options';
$_['text_seconds']                    = 'seconds';
$_['text_rotation_help']              = 'Changing your webhook secret? Put the new secret in "Webhook secret" and the old one here. Receivify keeps accepting the old one for 24 hours; clear this box after that.';

// Connection
$_['entry_status']                    = 'Accept crypto payments';
$_['help_status']                     = 'Yes shows "Bitcoin &amp; crypto" as a payment method at checkout. Default: No.';
$_['entry_api_url']                   = 'Receivify address';
$_['help_api_url']                    = 'Where Receivify lives. Keep https://receivify.io unless you run your own copy. Default: https://receivify.io';
$_['entry_api_key']                   = 'API key';
$_['help_api_key']                    = 'Starts with rcv_live_. Copy it from your Receivify dashboard, API keys. It stays on your server; customers never see it.';
$_['entry_webhook_secret']            = 'Webhook secret';
$_['help_webhook_secret']             = 'Starts with whsec_. Copy it from your Receivify dashboard, Webhooks. Without it, orders are never marked as paid.';
$_['entry_callback_url']              = 'Your webhook address';
$_['text_webhook_help']               = 'Copy this into your Receivify dashboard, Webhooks. Receivify tells your shop here when an order is paid. (It is also sent with every payment, so payments work before you add it.)';
$_['entry_test_connection']           = 'Check the connection';
$_['button_test_connection']          = 'Test connection';
$_['help_test_connection']            = 'Checks the SAVED settings: is the key accepted, which coins can be paid right now, does the webhook secret look right. Save first if you changed anything.';
$_['text_testing']                    = 'Testing…';
$_['error_test_connection']           = 'The test could not run. Reload the page and try again.';
$_['entry_webhook_secret_previous']   = 'Old webhook secret';
$_['help_webhook_secret_previous']    = 'Only while changing your webhook secret. Leave empty otherwise. Default: empty.';

// Connection: "Your Receivify account" panel (read from GET /api/v1/account)
$_['text_account']                    = 'Your Receivify account';
$_['text_account_refresh']            = 'Refresh';
$_['text_account_unverified']         = 'email not verified yet';
$_['text_account_plan']               = 'Plan';
$_['text_account_fee']                = '%s fee';
$_['text_account_next_tier']          = '%s more this month for %s';
$_['text_account_features']           = 'Features';
$_['text_account_unlocked']           = 'Unlocked';
$_['text_account_locked']             = 'Locked';
$_['text_account_payouts']            = 'Payout addresses';
$_['text_account_ready']              = 'Ready: %s';
$_['text_account_missing']            = 'Missing: %s (these coins are not offered)';
$_['text_account_held']               = '%s payment(s) held, waiting for you in the dashboard';
$_['text_account_webhooks_failing']   = 'Webhooks are failing (%s in the last 24 hours): paid orders may not be updated. Check your webhook address and secret.';
$_['text_account_activity']           = 'Last 30 days';
$_['text_account_activity_value']     = '%s payments, %s';
$_['text_account_last_payment']       = 'last payment %s';
$_['text_account_link_dashboard']     = 'Dashboard';
$_['text_account_link_payouts']       = 'Payout addresses';
$_['text_account_link_billing']       = 'Plan &amp; billing';
$_['text_account_link_customer_emails'] = 'Customer emails';
$_['text_account_link_webhooks']      = 'Webhooks';
$_['text_locked_prefix']              = 'Locked: %s';

// Coins
$_['entry_coin_mode']                 = 'How customers pick a coin';
$_['text_mode_choose']                = 'They choose from the coins you tick (recommended)';
$_['text_mode_fixed']                 = 'Always one coin, no choice';
$_['help_coin_mode']                  = 'With a choice, the customer picks a coin and network at checkout. Default: they choose.';
$_['entry_coins']                     = 'Coins you accept';
$_['help_coins']                      = 'Customers only see the ticked coins. Each coin must also have a payout address in your Receivify dashboard. Default: BTC, LTC, ETH, USDT (Tron), USDT (Ethereum), USDC (Base), SOL.';
$_['entry_asset']                     = 'The one coin';
$_['help_asset']                      = 'Only used with "Always one coin". Example: Bitcoin. Default: BTC.';
$_['text_select_all']                 = 'All';
$_['text_select_none']                = 'None';
$_['text_coin_search']                = 'Find a coin…';
$_['text_selected_count']             = 'ticked';

// Coin categories (the same labels in the catalog language file)
$_['text_cat_popular']                = 'Popular';
$_['text_cat_stablecoins']            = 'Stablecoins';
$_['text_cat_payments']               = 'Bitcoin &amp; payments coins';
$_['text_cat_native']                 = 'Ethereum &amp; L2 native';
$_['text_cat_defi']                   = 'DeFi &amp; other tokens';
$_['text_cat_wrapped']                = 'Wrapped &amp; bridged';
$_['text_cat_meme']                   = 'Meme';

// Checkout
$_['entry_return_mode']               = 'After paying';
$_['text_return_auto']                = 'Send the customer back to my shop automatically';
$_['text_return_button']              = 'Show a "Back to store" button only';
$_['help_return_mode']                = 'What the customer sees on the Receivify payment page once the order is paid. Default: back automatically.';
$_['entry_return_delay']              = 'Wait before sending them back';
$_['help_return_delay']               = 'How long the "Payment received" screen shows before returning to your shop, 0 to 30. Only with "automatically". Default: 3 seconds.';

// Appearance
$_['entry_layout']                    = 'Coin list style';
$_['text_layout_grid']                = 'Cards';
$_['text_layout_list']                = 'One per row';
$_['text_layout_compact']             = 'Dropdown';
$_['help_layout']                     = 'How the coins look at checkout. The dropdown suits shops that accept many coins. Default: cards.';
$_['entry_show_logos']                = 'Show logos next to coins';
$_['help_show_logos']                 = 'Shows each coin\'s logo in the list. No uses text only. Default: Yes.';
$_['entry_show_badges']               = 'Show the network on each logo';
$_['help_show_badges']                = 'A small badge (for example Tron or Ethereum) tells USDT on Tron from USDT on Ethereum. Default: Yes.';
$_['entry_group_coins']               = 'Group coins under headings';
$_['help_group_coins']                = 'Adds headings such as Popular and Stablecoins. A search box appears by itself above 8 coins. Default: No.';
$_['entry_accent']                    = 'Highlight colour';
$_['help_accent']                     = 'Colour of the selected coin and focus ring, as #rrggbb (example: #2563eb). Leave empty for the default dark grey.';
$_['entry_custom_css']                = 'Custom CSS';
$_['help_custom_css']                 = 'For developers. Only reaches the coin list, for example ".receivify-coin { border-radius: 4px; }". The character &lt; is removed. Default: empty.';

// Order handling
$_['entry_total']                     = 'Minimum order total';
$_['help_total']                      = 'Hide crypto for orders below this amount, in your default currency. Example: 10. Default: 0 (always shown).';
$_['entry_geo_zone']                  = 'Offer it in';
$_['help_geo_zone']                   = 'Only show crypto to customers in this geo zone. Default: everywhere.';
$_['entry_sort_order']                = 'Position in the payment list';
$_['help_sort_order']                 = 'Lower numbers show first among your payment methods. Default: 1.';
$_['help_status_mapping']             = 'The order status set at each step of a payment. An order that is already paid, shipped or complete is never moved back: a later event only adds a note.';
$_['entry_pending_status']            = 'Waiting for payment';
$_['help_pending_status']             = 'Set when the customer is sent to pay. Default: Pending.';
$_['entry_order_status']              = 'Paid';
$_['help_order_status']               = 'Set when the full amount has arrived. Safe to ship. Default: Complete.';
$_['entry_expired_status']            = 'Not paid in time';
$_['help_expired_status']             = 'Set when the payment time runs out with nothing paid. Default: Cancelled.';
$_['entry_confirming_status']         = 'Payment on its way';
$_['help_confirming_status']          = 'The payment is seen but not final yet. Do not ship. Default: Pending.';
$_['entry_partial_status']            = 'Paid too little';
$_['help_partial_status']             = 'Less than the full amount arrived. Default: keep the current status and add a note.';
$_['entry_cancelled_status']          = 'Payment cancelled';
$_['help_cancelled_status']           = 'Set when the payment is cancelled. Default: the same as "Not paid in time".';
$_['entry_failed_status']             = 'Payment failed';
$_['help_failed_status']              = 'Set when the payment fails. Default: Failed.';
$_['text_status_unchanged']           = '— keep the current status (note only) —';
$_['text_status_same_as_expired']     = '— same as "Not paid in time" —';

// Advanced
$_['entry_debug']                     = 'Keep a troubleshooting log';
$_['help_debug']                      = 'Writes payments and webhooks to system/storage/logs/receivify.log (never keys or secrets). Turn on only while fixing a problem. Default: No.';

// Errors: say what is wrong and how to fix it
$_['error_warning']                   = 'Some settings need fixing. The tab with the first problem is open below.';
$_['error_permission']                = 'You do not have permission to change Receivify. Ask an administrator to tick extension/payment/receivify under System, Users, User Groups.';
$_['error_api_url']                   = 'Enter the full Receivify address, starting with https:// (usually https://receivify.io).';
$_['error_api_key']                   = 'Paste your API key (it starts with rcv_live_). Find it in your Receivify dashboard under API keys.';
$_['error_accent']                    = 'Enter the colour as # followed by 6 letters or digits, for example #2563eb, or leave it empty.';
$_['error_return_delay']              = 'Enter a whole number of seconds from 0 to 30, for example 3.';
$_['error_total']                     = 'Enter an amount of 0 or more, for example 10, or leave it at 0.';
$_['error_sort_order']                = 'Enter a whole number, for example 1.';

// 1.5.2: "Receivify payment" on the order (locked fiat, coin, transactions)
$_['text_rcvpay_none']               = 'No payment recorded yet. Details appear here when Receivify reports the payment.';
$_['text_rcvpay_title']              = 'Receivify payment';
$_['text_rcvpay_fiat']               = 'Order total (locked)';
$_['text_rcvpay_crypto']             = 'Crypto amount';
$_['text_rcvpay_on_network']         = '%1$s on %2$s';
$_['text_rcvpay_received']           = 'Received';
$_['text_rcvpay_status']             = 'Status';
$_['text_rcvpay_paid_at']            = 'Paid at';
$_['text_rcvpay_transactions']       = 'Transactions';
$_['text_rcvpay_no_transactions']    = 'No transaction seen yet.';
$_['text_rcvpay_copy']               = 'Copy';
$_['text_rcvpay_copied']             = 'Copied';
$_['text_rcvpay_view']               = 'View on the block explorer';
$_['text_rcvpay_confirmations']      = '%1$d of %2$d confirmations';
$_['text_rcvpay_confirmed']          = 'Confirmed';
$_['text_rcvpay_underpaid']          = 'Underpaid: %s short.';
$_['text_rcvpay_overpaid']           = 'Overpaid: %s extra.';
$_['text_rcvpay_status_pending']     = 'Awaiting payment';
$_['text_rcvpay_status_confirming']  = 'Payment detected, confirming';
$_['text_rcvpay_status_partial']     = 'Underpaid';
$_['text_rcvpay_status_paid']        = 'Paid';
$_['text_rcvpay_status_swept']       = 'Paid';
$_['text_rcvpay_status_expired']     = 'Expired';
$_['text_rcvpay_status_cancelled']   = 'Cancelled';
$_['text_rcvpay_status_failed']      = 'Failed';
