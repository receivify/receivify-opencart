<?php
/**
 * Receivify for OpenCart — catalog controller.
 *
 *   index()    renders the coin picker + "Confirm order" button on the payment step
 *   confirm()  checks the chosen coin, creates the Receivify invoice and hands
 *              back the hosted checkout URL
 *   callback() receives the SIGNED webhook and advances the order
 *   orderInfo() (1.5.2) adds the "Receivify payment" panel to the customer's order page
 *
 * All HTTP and HMAC work is done by the shared PHP SDK in
 * system/library/receivify/Receivify.php — this file only translates between
 * Receivify events and OpenCart order history.
 */
if (!class_exists('Receivify')) {
    require_once DIR_SYSTEM . 'library/receivify/Receivify.php';
}
if (!class_exists('ReceivifyCoins')) {
    require_once DIR_SYSTEM . 'library/receivify/ReceivifyCoins.php';
}
if (!class_exists('ReceivifyOrderPayment')) {
    require_once DIR_SYSTEM . 'library/receivify/ReceivifyOrderPayment.php';
}

class ControllerExtensionPaymentReceivify extends Controller
{
    /**
     * The payment step: the coin picker (radio cards with each coin's bundled
     * logo and network badge, from the coins the owner enabled) and a confirm
     * button that posts the choice to confirm().
     */
    public function index()
    {
        $this->load->language('extension/payment/receivify');

        $data['button_confirm'] = $this->language->get('button_confirm');
        $data['text_redirect'] = $this->language->get('text_redirect');
        $data['text_choose_coin'] = $this->language->get('text_choose_coin');
        $data['confirm_url'] = $this->url->link('extension/payment/receivify/confirm', '', true);

        $base = !empty($this->request->server['HTTPS']) ? $this->config->get('config_ssl') : $this->config->get('config_url');
        if (!$base) $base = defined('HTTPS_SERVER') ? HTTPS_SERVER : HTTP_SERVER;
        $assets = rtrim($base, '/') . '/' . ReceivifyCoins::ASSETS_PATH;
        $data['coins_css'] = $assets . 'receivify-coins.css?v=' . ReceivifyCoins::VERSION;
        $data['picker_js'] = $assets . 'receivify-picker.js?v=' . ReceivifyCoins::VERSION;
        // Only coins with an active payout address (cached 5 minutes).
        $data['coins'] = ReceivifyCoins::cards(ReceivifyCoins::offered($this->config, $this->cache), $base);
        $data['fixed'] = ReceivifyCoins::fixed($this->config) !== '';

        // 1.4 appearance. Unset settings (an install upgraded from 1.3) keep the old look.
        $data['layout'] = ReceivifyCoins::layout($this->config->get('payment_receivify_layout'));
        $data['show_logos'] = $this->flag('payment_receivify_show_logos', true);
        $data['show_badges'] = $this->flag('payment_receivify_show_badges', true);
        $data['grouped'] = $this->flag('payment_receivify_group_coins', false);
        $data['search'] = count($data['coins']) > 8 && $data['layout'] !== 'compact';
        $labels = array();
        foreach (ReceivifyCoins::GROUPS as $group) {
            $labels[$group] = $this->language->get('text_cat_' . $group);
        }
        $data['coin_groups'] = $data['grouped']
            ? ReceivifyCoins::grouped($data['coins'], $labels)
            : array(array('id' => '', 'label' => '', 'coins' => $data['coins']));
        $data['text_coin_search'] = $this->language->get('text_coin_search');
        $data['text_coin_none'] = $this->language->get('text_coin_none');
        $classes = array('receivify-coins', 'receivify-coins--' . $data['layout']);
        if (!$data['show_logos']) $classes[] = 'receivify-coins--no-logos';
        if (!$data['show_badges']) $classes[] = 'receivify-coins--no-badges';
        $data['picker_class'] = implode(' ', $classes);
        // Accent colour + the merchant's CSS, nested under #receivify-payment. No "<" can survive cleanCss().
        $data['custom_style'] = ReceivifyCoins::styleBlock(
            '#receivify-payment',
            (string) $this->config->get('payment_receivify_accent'),
            (string) $this->config->get('payment_receivify_custom_css')
        );

        return $this->load->view('extension/payment/receivify', $data);
    }

    /** A 0/1 setting, with a default for installs that never saved it. */
    private function flag($key, $default)
    {
        $value = $this->config->get($key);
        if ($value === null || $value === '') return $default;
        return (bool) (int) $value;
    }

    /**
     * Create the invoice and return `{redirect: <checkout_url>}`.
     *
     * The order id is the invoice `reference`, which is how the webhook finds
     * the order again. `Idempotency-Key` plus the server-side `reference`
     * de-duplication mean a customer who double-clicks cannot mint two invoices.
     */
    public function confirm()
    {
        $this->load->language('extension/payment/receivify');
        $json = array();

        if (!isset($this->session->data['order_id'])) {
            $json['error'] = $this->language->get('error_order');
        } elseif (!isset($this->session->data['payment_method']['code'])
            || $this->session->data['payment_method']['code'] != 'receivify') {
            $json['error'] = $this->language->get('error_method');
        }

        // SERVER-SIDE CHECK of the coin: only one the owner enabled (fixed mode:
        // always the fixed coin). The form can post anything.
        $ticker = ReceivifyCoins::fixed($this->config);
        if (!$json && $ticker === '') {
            $posted = isset($this->request->post['coin']) ? (string) $this->request->post['coin']
                : (isset($this->request->get['coin']) ? (string) $this->request->get['coin'] : '');
            $posted = strtolower(trim($posted));
            if (!in_array($posted, ReceivifyCoins::payable($this->config, $this->cache), true)) {
                $json['error'] = $this->language->get('error_coin');
            } else {
                $ticker = $posted;
            }
        }

        if (!$json) {
            $this->load->model('checkout/order');
            $order_id = (int) $this->session->data['order_id'];
            $order_info = $this->model_checkout_order->getOrder($order_id);

            if (!$order_info) {
                $json['error'] = $this->language->get('error_order');
            } else {
                try {
                    // The order total in the STORE currency, converted to the
                    // order's currency exactly as OpenCart displays it, and sent
                    // as a string — money never round-trips through a float.
                    $total = $this->currency->format(
                        $order_info['total'],
                        $order_info['currency_code'],
                        $order_info['currency_value'],
                        false
                    );

                    $client = $this->receivify();   // also loads the SDK
                    // A Receivify ticker (`btc`, `usdt_tron`, …), validated above.
                    $coin = ReceivifyCoins::resolve($ticker);
                    $params = array(
                        'amount_fiat' => (string) $total,
                        'currency' => $order_info['currency_code'],
                        'asset' => $coin['asset'],
                        'callback_url' => $this->callbackUrl(),
                        // Back to the shop from the hosted checkout (https only).
                        'return_url' => $this->url->link('checkout/success', '', true),
                        'cancel_url' => $this->url->link('checkout/checkout', '', true),
                        // Hosted paid screen: seconds before it returns to return_url (0 = button only).
                        'return_redirect_seconds' => ReceivifyCoins::redirectSeconds(
                            (string) $this->config->get('payment_receivify_return_mode'),
                            (string) $this->config->get('payment_receivify_return_delay')
                        ),
                        'metadata' => array('order_id' => $order_id, 'source' => 'opencart'),
                    );
                    if ($coin['chain'] !== null) {
                        $params['chain'] = $coin['chain'];
                    }
                    foreach (array('return_url', 'cancel_url') as $k) {
                        $params[$k] = str_replace('&amp;', '&', (string) $params[$k]);
                        if (strpos($params[$k], 'https://') !== 0) {
                            unset($params[$k]);   // a plain-http dev shop: Receivify accepts https only
                        }
                    }
                    // `oc-<token>-<order_id>[-a<n>]`. The session keeps the same
                    // order_id when the customer confirms again after an invoice
                    // expired; createOrderInvoice then moves to a fresh attempt
                    // instead of replaying the dead invoice, while a double-click
                    // on the same attempt still returns the one open invoice.
                    $invoice = $client->createOrderInvoice($params, 'oc', $this->storeToken(), (string) $order_id);
                    if (!empty($invoice['id'])) {
                        $this->rememberAttempt($order_id, (string) $invoice['id']);
                        // 1.5.2: the locked fiat price and the coin, on the order from the start.
                        try {
                            ReceivifyOrderPayment::save($this->db, $order_id, Receivify::orderPayment($invoice, ReceivifyOrderPayment::get($this->db, $order_id)));
                        } catch (Exception $e) {
                            $this->log->write('Receivify: could not store payment details: ' . $e->getMessage());
                        }
                    }
                    $this->debug('invoice for order ' . $order_id . ': ' . (isset($invoice['id']) ? $invoice['id'] : '?')
                        . ' (' . $ticker . ', ' . $total . ' ' . $order_info['currency_code'] . ', status '
                        . (isset($invoice['status']) ? $invoice['status'] : '?') . ')');

                    if (empty($invoice['checkout_url'])) {
                        $json['error'] = $this->language->get('error_checkout_url');
                    } else {
                        $status_id = (int) $this->config->get('payment_receivify_pending_status_id');
                        $this->addHistory($order_id, $status_id ?: 1, $this->language->get('text_awaiting'), false);
                        $json['redirect'] = $invoice['checkout_url'];
                    }
                } catch (ReceivifyApiError $e) {
                    $this->log->write('Receivify createInvoice failed [' . $e->getErrorCode() . ']: ' . $e->getDetail());
                    $this->debug('createInvoice failed for order ' . $order_id . ' (' . $ticker . '): [' . $e->getErrorCode() . '] ' . $e->getDetail());
                    $json['error'] = $this->language->get('error_api');
                    if ($e->getErrorCode() === 'payout_address_missing') {
                        // That coin has no payout address (the cached readiness was stale).
                        ReceivifyCoins::payoutGate($this->config, $this->cache)->invalidate();
                        $json['error'] = $this->language->get('error_payout');
                    }
                } catch (Exception $e) {
                    $this->log->write('Receivify createInvoice failed: ' . $e->getMessage());
                    $json['error'] = $this->language->get('error_api');
                }
            }
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    /**
     * The signed webhook: index.php?route=extension/payment/receivify/callback
     *
     * Verify FIRST, trust nothing before that. Then de-duplicate on
     * (event, sequence) — delivery is at-least-once and a manual replay re-sends
     * the identical bytes.
     */
    public function callback()
    {
        // The RAW body. Never json_encode(json_decode($body)) — re-encoding
        // changes key order and escaping and the HMAC will not match.
        $raw = file_get_contents('php://input');
        $header = isset($this->request->server['HTTP_X_RECEIVIFY_SIGNATURE'])
            ? $this->request->server['HTTP_X_RECEIVIFY_SIGNATURE']
            : '';

        $event = $this->receivify()->readWebhook($raw, $header);
        if ($event === null) {
            $this->log->write('Receivify webhook rejected: signature verification failed.');
            $this->debug('webhook rejected: bad signature or timestamp (' . strlen((string) $raw) . ' bytes)');
            $this->respond(401, 'bad signature');
            return;
        }

        $name = Receivify::eventName($event);
        $data = Receivify::webhookData($event);
        $dedupe_key = Receivify::dedupeKey($event);       // "invoice.paid:42"
        // 0 when the reference belongs to another shop (see storeToken()).
        $parsed = isset($data['reference'])
            ? Receivify::parseOrderReference((string) $data['reference'], 'oc', $this->storeToken())
            : null;
        $order_id = ($parsed !== null && ctype_digit($parsed)) ? (int) $parsed : 0;

        // Claim the event. A duplicate delivery loses the race on the primary
        // key and is acknowledged without touching the order.
        if (!$this->claimEvent($dedupe_key, $order_id)) {
            $this->debug('webhook ' . $dedupe_key . ' for order ' . $order_id . ': duplicate, ignored');
            $this->respond(200, 'duplicate');
            return;
        }
        $this->debug('webhook ' . $dedupe_key . ' for order ' . $order_id . ' (invoice ' . (isset($data['id']) ? $data['id'] : '?') . ')');

        if ($order_id > 0) {
            $this->load->model('checkout/order');
            $order_info = $this->model_checkout_order->getOrder($order_id);

            if ($order_info) {
                // 1.5.2: what was paid (locked fiat, coin, txids) first, so each new
                // transaction's history note precedes the status change.
                $kind = Receivify::classifyEvent($name, is_array($data) ? $data : null);
                if ($kind !== 'test' && $kind !== 'ignore') {
                    $this->recordPayment($order_id, $order_info, $data);
                }
                $this->applyEvent($order_id, $order_info, $name, $data);
            }
        }

        // Any 2xx marks the delivery delivered; anything else is retried with
        // exponential backoff for up to 24 hours.
        $this->respond(200, 'ok');
    }

    /* ----------------------------------------------------------- internals */

    /**
     * Status mapping (1.4): each event moves the order to the status chosen in
     * the "Order statuses" tab. THE ONE RULE: an order that is already paid, or
     * that the merchant moved on (processing / shipped / complete), is never
     * moved back by a later event — it only gets a comment. invoice.paid,
     * invoice.swept and sweep.sent are three events for ONE payment and can
     * arrive out of order.
     */
    private function applyEvent($order_id, $order_info, $name, $data)
    {
        $paid_status = (int) $this->config->get('payment_receivify_order_status_id') ?: 5;
        $current = (int) $order_info['order_status_id'];
        $settled = array_map('intval', array_merge(
            array($paid_status),
            (array) $this->config->get('config_processing_status'),
            (array) $this->config->get('config_complete_status')
        ));
        // The configured "confirming" status is NOT paid, even if the merchant
        // picked one that OpenCart counts as processing.
        $confirming_status = (int) $this->config->get('payment_receivify_confirming_status_id');
        $already_paid = in_array($current, $settled, true)
            && ($current !== $confirming_status || $current === $paid_status);

        // A "paid" event only counts when data.status is paid/swept (defence in depth).
        $kind = Receivify::classifyEvent($name, is_array($data) ? $data : null);
        $target = 0;          // 0 = keep the current status (comment only)
        $comment = '';
        $notify = false;

        switch ($kind) {
            case 'paid':
                if ($already_paid) {
                    $this->debug('order ' . $order_id . ': already paid, ' . $name . ' changes nothing');
                    return;
                }
                // 1.5.5: the invoice must cover the order as it is NOW. The total can
                // change after an invoice was made, and the earlier link stays payable.
                $problem = Receivify::paidProblem($data, $this->currency->format(
                    $order_info['total'], $order_info['currency_code'], $order_info['currency_value'], false
                ), (string) $order_info['currency_code']);
                if ($problem !== '') {
                    $kind = 'review';
                    $target = $name === 'invoice.paid' ? (int) $this->config->get('payment_receivify_partial_status_id') : 0;
                    $comment = 'Receivify: invoice ' . (isset($data['id']) ? $data['id'] : '?') . ' was paid, but it does not cover this order ('
                        . $problem . '). Do not ship. Needs manual review.';
                    break;
                }
                $target = $paid_status;
                $notify = true;
                $comment = sprintf($this->lang('text_paid'), $name, isset($data['id']) ? $data['id'] : '');
                break;

            case 'confirming':
                $target = $confirming_status;
                $comment = $this->lang('text_confirming');
                break;

            case 'underpaid':
            case 'underpaid_expired':
                $target = (int) $this->config->get('payment_receivify_partial_status_id');
                $comment = sprintf(
                    $this->lang('text_underpaid'),
                    isset($data['amount_received']) ? $data['amount_received'] : '?',
                    isset($data['amount_expected']) ? $data['amount_expected'] : '?'
                );
                break;

            case 'expired':
            case 'cancelled':
                // An EARLIER payment attempt dying must not cancel the order a
                // newer attempt (same order, fresh invoice) is paying.
                $latest = $this->latestAttempt($order_id);
                if ($already_paid || ($latest !== null && isset($data['id']) && $latest !== (string) $data['id'])) {
                    $this->debug('order ' . $order_id . ': ' . $name . ' ignored (order paid, or an older attempt)');
                    return;
                }
                $expired_status = (int) $this->config->get('payment_receivify_expired_status_id') ?: 7;
                $target = $expired_status;
                if ($kind === 'cancelled') {
                    $target = (int) $this->config->get('payment_receivify_cancelled_status_id') ?: $expired_status;
                }
                $comment = $this->lang('text_expired');
                break;

            case 'partial_forwarded':
                // invoice.partial_forwarded: a part payment was forwarded. The
                // invoice is NOT paid — a note only, the status stays.
                $comment = sprintf(
                    $this->lang('text_partial_forwarded'),
                    isset($data['amount_received']) ? $data['amount_received'] : '?',
                    isset($data['amount_expected']) ? $data['amount_expected'] : '?'
                );
                break;

            case 'failed':
                $target = (int) $this->config->get('payment_receivify_failed_status_id') ?: 10;
                $comment = $this->lang('text_failed');
                break;

            default:
                // 'test'   — POST /api/v1/webhooks/test. Acknowledge, change nothing.
                // 'ignore' — forward.* and any event name added after this
                //            plugin was written. Receivers MUST ignore them.
                return;
        }

        if ($already_paid || $target === 0) {
            $target = $current;   // never downgrade; or "keep the current status" was chosen
        }
        $this->debug('order ' . $order_id . ': ' . $name . ' -> status ' . $target . ($target === $current ? ' (unchanged)' : ''));
        $this->addHistory($order_id, $target, $comment, $notify);

        // Server-side hook (1.6.0): register an OpenCart event on the trigger
        // "receivify/payment_status/after"; its handler receives
        // (order_id, status, event name, invoice data). status: paid, review (paid,
        // but not enough for this order), confirming,
        // underpaid, underpaid_expired, expired, cancelled, failed, partial_forwarded.
        if (isset($this->event) && is_object($this->event) && method_exists($this->event, 'trigger')) {
            $this->event->trigger('receivify/payment_status/after', array($order_id, $kind, $name, $data));
        }
    }

    /**
     * 1.5.2: merge the event's invoice into `receivify_payment`
     * (Receivify::orderPayment: txids accumulate, confirmations only grow, a
     * paid invoice never reads unpaid again) and add ONE history note per new
     * transaction. A repeat changes nothing and notes nothing. An event for an
     * EARLIER attempt with no money never replaces the current one. A webhook
     * from a Receivify that predates `payments` costs one public status read.
     */
    private function recordPayment($order_id, $order_info, array $data)
    {
        $invoice_id = isset($data['id']) ? (string) $data['id'] : '';
        if ($invoice_id === '') {
            return;
        }
        try {
            $latest = $this->latestAttempt($order_id);
            $money = (isset($data['amount_received']) && (string) $data['amount_received'] !== '0') || !empty($data['payments']);
            if ($latest !== null && $latest !== $invoice_id && !$money) {
                return;
            }
            $invoice = $data;
            if (!array_key_exists('payments', $data)) {
                try {
                    $invoice = array_merge($data, $this->receivify()->getPublicInvoice($invoice_id));
                } catch (Exception $e) {
                    $this->debug('order ' . $order_id . ': could not read invoice ' . $invoice_id . ' for its payment details: ' . $e->getMessage());
                }
            }
            $before = ReceivifyOrderPayment::get($this->db, $order_id);
            $after = Receivify::orderPayment($invoice, $before);
            if (!Receivify::orderPaymentChanged($before, $after)) {
                return;
            }
            ReceivifyOrderPayment::save($this->db, $order_id, $after);
            foreach (Receivify::newPayments($before, $after) as $tx) {
                $amount = Receivify::paymentAmountText($after, $tx);
                $comment = sprintf(
                    $this->lang('text_tx_note'),
                    $tx['txid'],
                    $amount !== '' ? $amount : $after['symbol'],
                    $after['network'] !== '' ? $after['network'] : $after['symbol']
                );
                if ($tx['explorer_url'] !== '') {
                    $comment .= ' ' . $tx['explorer_url'];
                }
                // Same status: a note only, no customer email.
                $this->addHistory($order_id, (int) $order_info['order_status_id'], $comment, false);
            }
        } catch (Exception $e) {
            // Display information only: never fail the delivery over it.
            $this->log->write('Receivify: could not record payment details for order ' . $order_id . ': ' . $e->getMessage());
        }
    }

    /**
     * 1.5.2, event `catalog/view/account/order_info/after` (registered by the
     * admin install / settings save): the "Receivify payment" panel on the
     * customer's My Account order page, from the stored details only.
     * Inserted before the order history heading, else appended.
     */
    public function orderInfo(&$route = '', &$data = array(), &$output = null)
    {
        $order_id = isset($data['order_id']) ? (int) $data['order_id'] : 0;
        if ($order_id <= 0 || !is_string($output)) {
            return;
        }
        $details = ReceivifyOrderPayment::get($this->db, $order_id);
        if (!$details || (empty($details['payments']) && !in_array($details['status'], array('confirming', 'partial', 'paid', 'swept'), true))) {
            return;
        }
        // Into its own Language object: the page's strings stay untouched.
        $language = new Language($this->config->get('config_language'));
        $language->load('extension/payment/receivify');
        $panel = '<div class="receivify-payment-box">' . ReceivifyOrderPayment::panelHtml($details, $language, 'h3') . '</div>';
        // Default theme: before "Order History"; else before the buttons row. A
        // theme with neither gets nothing rather than HTML after </html>.
        $markers = array('<div class="buttons clearfix">');
        if (isset($data['text_history']) && is_string($data['text_history'])) {
            array_unshift($markers, '<h3>' . $data['text_history'] . '</h3>');
        }
        foreach ($markers as $marker) {
            $pos = strpos($output, $marker);
            if ($pos !== false) {
                $output = substr($output, 0, $pos) . $panel . substr($output, $pos);
                return;
            }
        }
    }

    /** Debug log (Settings → Debug logging): system/storage/logs/receivify.log. Never pass secrets here. */
    private function debug($message)
    {
        if (!$this->config->get('payment_receivify_debug')) return;
        static $log = null;
        if ($log === null) $log = new Log('receivify.log');
        $log->write('[receivify] ' . $message);
    }

    /** @return Receivify */
    private function receivify()
    {
        return new Receivify(
            (string) $this->config->get('payment_receivify_api_url'),
            (string) $this->config->get('payment_receivify_api_key'),
            array(
                // Current secret first, previous second. A rotation keeps the
                // previous secret acceptable for its grace window, so during a
                // rotation two secrets are legitimately valid.
                'webhook_secrets' => array_filter(array(
                    (string) $this->config->get('payment_receivify_webhook_secret'),
                    (string) $this->config->get('payment_receivify_webhook_secret_previous'),
                )),
                'timeout' => 30,
                'user_agent' => 'opencart',
            )
        );
    }

    /**
     * A random token for THIS store install, created once.
     *
     * The invoice `reference` is `oc-<token>-<order_id>`. A bare order id
     * collides when two shops share one Receivify account, or a reinstalled
     * shop restarts its order numbers: Receivify would replay the other order's
     * invoice or refuse with 409.
     *
     * Stored under its own setting code, `receivify_internal`, because saving
     * the extension settings deletes and rewrites every `payment_receivify` key,
     * and uninstalling deletes them. This token must survive both, or pending
     * orders' webhooks would look like another shop's.
     */
    private function storeToken()
    {
        $token = (string) $this->config->get('receivify_internal_store_token');
        if (preg_match('/^[a-f0-9]{10}$/', $token)) {
            return $token;
        }
        $row = $this->db->query(
            "SELECT `value` FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '0' "
            . "AND `code` = 'receivify_internal' AND `key` = 'receivify_internal_store_token' LIMIT 1"
        );
        if ($row->num_rows && preg_match('/^[a-f0-9]{10}$/', $row->row['value'])) {
            $token = $row->row['value'];
        } else {
            $token = Receivify::newStoreToken();
            $this->db->query(
                "INSERT INTO `" . DB_PREFIX . "setting` SET `store_id` = '0', `code` = 'receivify_internal', "
                . "`key` = 'receivify_internal_store_token', `value` = '" . $this->db->escape($token) . "', `serialized` = '0'"
            );
        }
        $this->config->set('receivify_internal_store_token', $token);
        return $token;
    }

    private function callbackUrl()
    {
        return $this->url->link('extension/payment/receivify/callback', '', true);
    }

    /**
     * Insert the event key, or report that we have already seen it. The PRIMARY
     * KEY makes this atomic even if two deliveries arrive at once.
     *
     * @return bool true when this process owns the event
     */
    /**
     * Record the invoice of the order's CURRENT payment attempt. Reuses the
     * receivify_event table (key `attempt:<order>:<invoice>`) so no schema
     * change is needed; INSERT IGNORE keeps a repeat confirm a no-op.
     */
    private function rememberAttempt($order_id, $invoice_id)
    {
        try {
            $this->db->query(
                "INSERT IGNORE INTO `" . DB_PREFIX . "receivify_event` SET "
                . "`event_key` = '" . $this->db->escape('attempt:' . (int) $order_id . ':' . $invoice_id) . "', "
                . "`order_id` = '" . (int) $order_id . "', "
                . "`date_added` = NOW()"
            );
        } catch (Exception $e) {
            $this->log->write('Receivify: could not record payment attempt: ' . $e->getMessage());
        }
    }

    /** The invoice id of the order's newest attempt, or null when none is recorded. */
    private function latestAttempt($order_id)
    {
        try {
            $prefix = 'attempt:' . (int) $order_id . ':';
            $q = $this->db->query(
                "SELECT `event_key` FROM `" . DB_PREFIX . "receivify_event` WHERE `event_key` LIKE '"
                . $this->db->escape($prefix) . "%' ORDER BY `date_added` DESC LIMIT 1"
            );
            return $q->num_rows ? substr($q->row['event_key'], strlen($prefix)) : null;
        } catch (Exception $e) {
            return null;
        }
    }

    private function claimEvent($dedupe_key, $order_id)
    {
        $key = $this->db->escape($dedupe_key);
        try {
            $existing = $this->db->query(
                "SELECT `event_key` FROM `" . DB_PREFIX . "receivify_event` WHERE `event_key` = '" . $key . "'"
            );
            if ($existing->num_rows) {
                return false;
            }
            $this->db->query(
                "INSERT INTO `" . DB_PREFIX . "receivify_event` SET "
                . "`event_key` = '" . $key . "', "
                . "`order_id` = '" . (int) $order_id . "', "
                . "`date_added` = NOW()"
            );
            return true;
        } catch (Exception $e) {
            // Either a concurrent delivery just won the primary-key race — in
            // which case this one IS a duplicate — or the table is missing and
            // the extension needs re-installing. Either way, refuse to act
            // rather than risk acting twice, and say so in the log.
            $this->log->write('Receivify webhook de-duplication failed: ' . $e->getMessage());
            return false;
        }
    }

    /** OpenCart 3.x calls it addOrderHistory(); 4.x renamed it addHistory(). Support both. */
    private function addHistory($order_id, $status_id, $comment, $notify)
    {
        $this->load->model('checkout/order');
        if (method_exists($this->model_checkout_order, 'addHistory')) {
            $this->model_checkout_order->addHistory($order_id, $status_id, $comment, $notify);
        } else {
            $this->model_checkout_order->addOrderHistory($order_id, $status_id, $comment, $notify);
        }
    }

    /** Language strings, loaded lazily — the webhook has no checkout context. */
    private function lang($key)
    {
        static $loaded = false;
        if (!$loaded) {
            $this->load->language('extension/payment/receivify');
            $loaded = true;
        }
        return $this->language->get($key);
    }

    private function respond($status, $body)
    {
        $protocol = isset($this->request->server['SERVER_PROTOCOL'])
            ? $this->request->server['SERVER_PROTOCOL']
            : 'HTTP/1.1';
        $reason = ($status === 200) ? 'OK' : 'Unauthorized';

        $this->response->addHeader($protocol . ' ' . (int) $status . ' ' . $reason);
        $this->response->addHeader('Content-Type: text/plain; charset=utf-8');
        $this->response->setOutput($body);
    }
}
