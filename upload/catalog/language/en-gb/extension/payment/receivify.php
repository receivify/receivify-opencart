<?php
// Receivify for OpenCart — catalog language (en-gb)

// Text
$_['text_title']        = 'Bitcoin &amp; crypto (Receivify)';
$_['text_redirect']     = 'You will be redirected to Receivify to complete your payment.';
$_['text_choose_coin']  = 'Pay with';
$_['text_awaiting']     = 'Awaiting crypto payment via Receivify.';
$_['text_paid']         = 'Receivify: payment confirmed on-chain (%s). Invoice %s.';
$_['text_confirming']   = 'Receivify: payment detected, awaiting confirmations. Do not ship yet.';
$_['text_underpaid']    = 'Receivify: under-payment — received %s of %s base units.';
$_['text_expired']      = 'Receivify: invoice expired or was cancelled without payment.';
$_['text_failed']       = 'Receivify: settlement failed. Needs review.';
$_['text_partial_forwarded'] = 'Receivify: a part payment was forwarded (%s of %s base units). The order is NOT paid. Needs a human.';

// Button
$_['button_confirm']    = 'Confirm order';

// Error
$_['error_order']       = 'Your order could not be found. Please start the checkout again.';
$_['error_method']      = 'Receivify is not the selected payment method for this order.';
$_['error_coin']        = 'Please choose one of the listed coins to pay with.';
$_['error_api']         = 'The payment provider could not be reached. Please try again or choose another method.';
$_['error_checkout_url'] = 'Receivify did not return a checkout URL. Please try again.';

// 1.4: coin categories and the picker search box
$_['text_cat_popular']     = 'Popular';
$_['text_cat_stablecoins'] = 'Stablecoins';
$_['text_cat_payments']    = 'Bitcoin &amp; payments coins';
$_['text_cat_native']      = 'Ethereum &amp; L2 native';
$_['text_cat_defi']        = 'DeFi &amp; other tokens';
$_['text_cat_wrapped']     = 'Wrapped &amp; bridged';
$_['text_cat_meme']        = 'Meme';
$_['text_coin_search']     = 'Search coins';
$_['text_coin_none']       = 'No coin matches your search.';
$_['text_event_comment']   = 'Receivify: %s (order status left unchanged).';
$_['error_payout']    = 'This coin is not available right now, please choose another.';

// 1.5.2: "Receivify payment" on the order (locked fiat, coin, transactions)
$_['text_tx_note']                   = 'Receivify: payment transaction %1$s (%2$s on %3$s).';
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
