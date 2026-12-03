<?php
/**
 * Receivify for OpenCart — admin controller.
 *
 * Settings live in the standard `payment_receivify_*` setting group. install()
 * creates the webhook de-duplication table; uninstall() drops the settings but
 * deliberately KEEPS the table, so re-installing does not replay old events.
 *
 * order() (1.5.2) is the "Receivify payment" tab on Sales > Orders > order info:
 * OpenCart calls extension/payment/<payment_code>/order and shows what it
 * returns as a tab titled with heading_title.
 *
 * testConnection() (1.4) is the AJAX action behind the "Test connection"
 * button. OpenCart's admin login check enforces user_token on every admin
 * route; the action also requires modify permission on this extension.
 */
if (!class_exists('ReceivifyCoins')) {
    require_once DIR_SYSTEM . 'library/receivify/ReceivifyCoins.php';
}
if (!class_exists('ReceivifyDiagnostics')) {
    require_once DIR_SYSTEM . 'library/receivify/ReceivifyDiagnostics.php';
}
if (!class_exists('ReceivifyOrderPayment')) {
    require_once DIR_SYSTEM . 'library/receivify/ReceivifyOrderPayment.php';
}

class ControllerExtensionPaymentReceivify extends Controller
{
    private $error = array();

    public function index()
    {
        $this->load->language('extension/payment/receivify');
        $this->document->setTitle($this->language->get('heading_title'));
        $this->load->model('setting/setting');

        if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
            $post = $this->request->post;
            // Only real tickers; nothing ticked falls back to the defaults (an empty picker sells nothing).
            $coins = ReceivifyCoins::sanitize(isset($post['payment_receivify_coins']) ? $post['payment_receivify_coins'] : array());
            $post['payment_receivify_coins'] = $coins ? $coins : ReceivifyCoins::DEFAULTS;
            $post['payment_receivify_coin_mode'] = (isset($post['payment_receivify_coin_mode']) && $post['payment_receivify_coin_mode'] === 'fixed') ? 'fixed' : 'choose';
            // 1.4 appearance and behaviour: whitelisted / normalised before saving.
            $post['payment_receivify_layout'] = ReceivifyCoins::layout(isset($post['payment_receivify_layout']) ? $post['payment_receivify_layout'] : 'grid');
            foreach (array('group_coins', 'debug', 'show_logos', 'show_badges') as $flag) {
                // Each checkbox has a hidden "0" input before it, so "off" is posted too.
                $key = 'payment_receivify_' . $flag;
                $post[$key] = (isset($post[$key]) && (string) $post[$key] === '1') ? 1 : 0;
            }
            $post['payment_receivify_accent'] = ReceivifyCoins::colour(isset($post['payment_receivify_accent']) ? $post['payment_receivify_accent'] : '');
            $post['payment_receivify_return_mode'] = (isset($post['payment_receivify_return_mode']) && $post['payment_receivify_return_mode'] === 'button') ? 'button' : 'auto';
            $post['payment_receivify_return_delay'] = ReceivifyCoins::returnDelay(isset($post['payment_receivify_return_delay']) ? $post['payment_receivify_return_delay'] : '3');
            $post['payment_receivify_custom_css'] = ReceivifyCoins::cleanCss(isset($post['payment_receivify_custom_css']) ? $post['payment_receivify_custom_css'] : '');
            foreach (array('pending', 'confirming', 'order', 'partial', 'expired', 'cancelled', 'failed') as $status) {
                $key = 'payment_receivify_' . $status . '_status_id';
                $post[$key] = isset($post[$key]) ? (int) $post[$key] : 0;
            }
            $this->model_setting_setting->editSetting('payment_receivify', $post);
            // 1.5.2: shops upgraded in place get the payment table and the order-page event here.
            $this->installPaymentDetails();
            $this->session->data['success'] = $this->language->get('text_success');
            $this->response->redirect($this->url->link(
                'marketplace/extension',
                'user_token=' . $this->session->data['user_token'] . '&type=payment',
                true
            ));
        }

        $data['heading_title'] = $this->language->get('heading_title');
        foreach (array(
            'text_edit', 'text_enabled', 'text_disabled', 'text_all_zones', 'text_yes', 'text_no',
            'text_more_options', 'text_seconds', 'text_webhook_help', 'text_rotation_help',
            'button_save', 'button_cancel',
            // tabs
            'tab_connection', 'tab_coins', 'tab_checkout', 'tab_appearance', 'tab_orders', 'tab_advanced',
            // connection
            'entry_status', 'help_status', 'entry_api_url', 'help_api_url', 'entry_api_key', 'help_api_key',
            'entry_webhook_secret', 'help_webhook_secret', 'entry_callback_url',
            'entry_test_connection', 'button_test_connection', 'help_test_connection', 'text_testing', 'error_test_connection',
            'entry_webhook_secret_previous', 'help_webhook_secret_previous',
            'text_account', 'text_account_refresh', 'text_account_unverified', 'text_account_plan', 'text_account_features',
            'text_account_unlocked', 'text_account_locked', 'text_account_payouts', 'text_account_activity',
            // coins
            'entry_coin_mode', 'text_mode_choose', 'text_mode_fixed', 'help_coin_mode', 'entry_coins', 'help_coins',
            'entry_asset', 'help_asset', 'text_select_all', 'text_select_none', 'text_coin_search', 'text_selected_count',
            // checkout
            'entry_return_mode', 'text_return_auto', 'text_return_button', 'help_return_mode', 'entry_return_delay', 'help_return_delay',
            // appearance
            'entry_layout', 'text_layout_grid', 'text_layout_list', 'text_layout_compact', 'help_layout',
            'entry_show_logos', 'help_show_logos', 'entry_show_badges', 'help_show_badges', 'entry_group_coins', 'help_group_coins',
            'entry_accent', 'help_accent', 'entry_custom_css', 'help_custom_css',
            // order handling
            'entry_total', 'help_total', 'entry_geo_zone', 'help_geo_zone', 'entry_sort_order', 'help_sort_order', 'help_status_mapping',
            'entry_pending_status', 'help_pending_status', 'entry_order_status', 'help_order_status',
            'entry_expired_status', 'help_expired_status', 'entry_confirming_status', 'help_confirming_status',
            'entry_partial_status', 'help_partial_status', 'entry_cancelled_status', 'help_cancelled_status',
            'entry_failed_status', 'help_failed_status', 'text_status_unchanged', 'text_status_same_as_expired',
            // advanced
            'entry_debug', 'help_debug',
        ) as $key) {
            $data[$key] = $this->language->get($key);
        }

        $data['error_warning'] = isset($this->error['warning']) ? $this->error['warning'] : '';
        foreach (array('api_url', 'api_key', 'accent', 'return_delay', 'total', 'sort_order') as $field) {
            $data['error_' . $field] = isset($this->error[$field]) ? $this->error[$field] : '';
        }

        $data['breadcrumbs'] = array();
        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true),
        );
        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true),
        );
        $data['breadcrumbs'][] = array(
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/payment/receivify', 'user_token=' . $this->session->data['user_token'], true),
        );

        $data['action'] = $this->url->link('extension/payment/receivify', 'user_token=' . $this->session->data['user_token'], true);
        $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true);
        // The AJAX URL for "Test connection". url->link() HTML-encodes "&"; the script needs the raw URL.
        $data['test_url'] = str_replace('&amp;', '&', $this->url->link('extension/payment/receivify/testConnection', 'user_token=' . $this->session->data['user_token'], true));

        // The URL the merchant pastes into Receivify (and that we send as
        // `callback_url` on every invoice).
        $data['callback_url'] = HTTPS_CATALOG . 'index.php?route=extension/payment/receivify/callback';

        $fields = array(
            'api_url' => 'https://receivify.io',
            'api_key' => '',
            'webhook_secret' => '',
            'webhook_secret_previous' => '',
            'asset' => 'btc',
            'total' => '0',
            'order_status_id' => 5,      // Complete
            'pending_status_id' => 1,    // Pending
            'confirming_status_id' => 1, // Pending
            'expired_status_id' => 7,    // Cancelled
            'failed_status_id' => 10,    // Failed
            'partial_status_id' => 0,    // 0 = keep the current status (comment only), as before 1.4
            'cancelled_status_id' => 0,  // 0 = same as the expired status, as before 1.4
            'geo_zone_id' => 0,
            'status' => 0,
            'sort_order' => 1,
            // 1.4 appearance — the defaults are the pre-1.4 look.
            'layout' => 'grid',
            'group_coins' => 0,
            'show_logos' => 1,
            'show_badges' => 1,
            'accent' => '',
            'custom_css' => '',
            'debug' => 0,
            // 1.5: the hosted page's paid screen (3 s countdown = what it always did).
            'return_mode' => 'auto',
            'return_delay' => 3,
        );
        foreach ($fields as $field => $default) {
            $key = 'payment_receivify_' . $field;
            if (isset($this->request->post[$key])) {
                $data[$key] = $this->request->post[$key];
            } else {
                $value = $this->config->get($key);
                $data[$key] = ($value === null || $value === '') ? $default : $value;
            }
        }

        // Accepted coins: the generated list (system/library/receivify/coins.php),
        // each with its bundled logo and network badge.
        $data['payment_receivify_coin_mode'] = isset($this->request->post['payment_receivify_coin_mode'])
            ? $this->request->post['payment_receivify_coin_mode']
            : ReceivifyCoins::mode($this->config);   // pre-1.3 single coin -> 'fixed'
        $saved = isset($this->request->post['payment_receivify_coins'])
            ? $this->request->post['payment_receivify_coins']
            : $this->config->get('payment_receivify_coins');
        $enabled = ReceivifyCoins::sanitize($saved);
        if (!$enabled) $enabled = ReceivifyCoins::DEFAULTS;
        $cards = array();
        foreach (ReceivifyCoins::cards(array_keys(ReceivifyCoins::all()), HTTPS_CATALOG) as $card) {
            $card['checked'] = in_array($card['id'], $enabled, true);
            $cards[] = $card;
        }
        // 1.4: the grid is grouped by category, with a heading and All / None per group.
        $data['coin_groups'] = ReceivifyCoins::grouped($cards, $this->groupLabels());
        $data['coins_total'] = count($cards);
        $data['coins_selected'] = count($enabled);
        // The fixed-coin dropdown (the pre-1.3 "Settlement coin" setting), in <optgroup>s.
        $data['asset_groups'] = array();
        foreach ($data['coin_groups'] as $group) {
            $options = array();
            foreach ($group['coins'] as $card) {
                $options[] = array('code' => $card['id'], 'name' => $card['label']);
            }
            $data['asset_groups'][] = array('label' => $group['label'], 'options' => $options);
        }
        $data['version'] = ReceivifyCoins::VERSION;

        // "Your Receivify account" panel (Connection tab). null = render nothing.
        $data['account'] = $this->accountPanel(!empty($this->request->get['receivify_refresh_account']));
        $data['account_refresh'] = $this->url->link('extension/payment/receivify', 'user_token=' . $this->session->data['user_token'] . '&receivify_refresh_account=1', true);

        $this->load->model('localisation/order_status');
        $data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

        $this->load->model('localisation/geo_zone');
        $data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/payment/receivify', $data));
    }

    /**
     * "Test connection" (AJAX, JSON). Runs against the SAVED settings, so what
     * it reports is what the checkout uses. Never echoes the key or secrets.
     */
    public function testConnection()
    {
        $this->load->language('extension/payment/receivify');
        $json = array();
        if (!$this->user->hasPermission('modify', 'extension/payment/receivify')) {
            $json['error'] = $this->language->get('error_permission');
        } else {
            $json = ReceivifyDiagnostics::run(
                (string) $this->config->get('payment_receivify_api_url'),
                (string) $this->config->get('payment_receivify_api_key'),
                (string) $this->config->get('payment_receivify_webhook_secret'),
                (string) $this->config->get('payment_receivify_webhook_secret_previous')
            );
            // Which of the merchant's accepted coins cannot settle right now.
            if ($json['live']) {
                $accepted = ReceivifyCoins::sanitize($this->config->get('payment_receivify_coins'));
                if (!$accepted) $accepted = ReceivifyCoins::DEFAULTS;
                $all = ReceivifyCoins::all();
                $offline = array();
                foreach ($accepted as $ticker) {
                    if (!in_array($all[$ticker]['asset'], $json['live'], true)) {
                        $offline[] = $all[$ticker]['label'];
                    }
                }
                $json['checks'][] = array(
                    'label' => 'Accepted coins',
                    'ok' => !$offline,
                    'detail' => $offline
                        ? 'Cannot settle right now (customers will not see them): ' . implode(', ', $offline)
                        : 'All ' . count($accepted) . ' accepted coins can settle now.',
                );
                if ($offline) $json['ok'] = false;
            }
        }
        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    /**
     * Called by the extension installer. The de-duplication table is what makes
     * a repeat webhook delivery a no-op.
     */
    public function install()
    {
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "receivify_event` ("
            . "`event_key` VARCHAR(191) NOT NULL,"
            . "`order_id` INT(11) NOT NULL DEFAULT '0',"
            . "`date_added` DATETIME NOT NULL,"
            . "PRIMARY KEY (`event_key`)"
            . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;"
        );
        $this->installPaymentDetails();
    }

    /**
     * The event table is intentionally NOT dropped: uninstall/reinstall must not
     * make already-applied webhooks apply a second time. Nor is the payment
     * details table: orders keep their transaction history.
     */
    public function uninstall()
    {
        $this->load->model('setting/setting');
        $this->model_setting_setting->deleteSetting('payment_receivify');
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode(ReceivifyOrderPayment::EVENT_CODE);
    }

    /**
     * 1.5.2: the payment details table, and the event that adds the
     * "Receivify payment" panel to the customer's order page. Idempotent.
     */
    private function installPaymentDetails()
    {
        try {
            ReceivifyOrderPayment::ensureTable($this->db);
            $this->load->model('setting/event');
            $this->model_setting_event->deleteEventByCode(ReceivifyOrderPayment::EVENT_CODE);
            $this->model_setting_event->addEvent(ReceivifyOrderPayment::EVENT_CODE, ReceivifyOrderPayment::EVENT_TRIGGER, ReceivifyOrderPayment::EVENT_ACTION);
        } catch (Exception $e) {
            $this->log->write('Receivify: could not set up the order payment details: ' . $e->getMessage());
        }
    }

    /**
     * Sales > Orders > order info: the "Receivify payment" tab, from the
     * stored details only (no API call). Empty output hides the tab.
     */
    public function order()
    {
        $order_id = isset($this->request->get['order_id']) ? (int) $this->request->get['order_id'] : 0;
        if ($order_id <= 0) {
            return '';
        }
        $this->load->language('extension/payment/receivify');
        $details = ReceivifyOrderPayment::get($this->db, $order_id);
        if (!$details) {
            return '<p>' . htmlspecialchars((string) $this->language->get('text_rcvpay_none'), ENT_QUOTES, 'UTF-8') . '</p>';
        }
        return ReceivifyOrderPayment::panelHtml($details, $this->language, 'h4');
    }

    /**
     * GET /api/v1/account with the SAVED key, cached 5 minutes under
     * 'receivify.account' (failures too, so a dead API is not called on every
     * page view). $refresh bypasses the cache. Returns a small, pre-formatted
     * array for the template, or null to render nothing (fail soft).
     */
    private function accountPanel($refresh)
    {
        $url = (string) $this->config->get('payment_receivify_api_url');
        $key = (string) $this->config->get('payment_receivify_api_key');
        if (trim($key) === '') return null;
        $hash = md5($url . '|' . $key);
        $cached = $refresh ? null : $this->cache->get('receivify.account');
        if (is_array($cached) && isset($cached['t'], $cached['hash']) && $cached['hash'] === $hash
            && $cached['t'] > time() - 300 && array_key_exists('data', $cached)) {
            $json = $cached['data'];
        } else {
            $json = ReceivifyDiagnostics::account($url, $key);
            $this->cache->set('receivify.account', array('t' => time(), 'hash' => $hash, 'data' => $json));
        }
        if (!is_array($json)) return null;

        $l = $this->language;
        $arr = function ($a, $k) { return isset($a[$k]) && is_array($a[$k]) ? $a[$k] : array(); };
        $str = function ($a, $k) { return isset($a[$k]) && is_scalar($a[$k]) ? trim((string) $a[$k]) : ''; };
        $pct = function ($bps) { return rtrim(rtrim(number_format(((float) $bps) / 100, 2, '.', ''), '0'), '.') . '%'; };
        $usd = function ($v) { return '$' . number_format((float) $v, ((float) $v) < 100 ? 2 : 0); };
        $list = function ($v) {
            return is_array($v) ? implode(', ', array_filter(array_map('strval', array_filter($v, 'is_scalar')), 'strlen')) : '';
        };

        $account = $arr($json, 'account');
        $plan = $arr($json, 'plan');
        $fees = $arr($json, 'fees');
        $payouts = $arr($json, 'payouts');
        $webhooks = $arr($json, 'webhooks');
        $activity = $arr($json, 'activity');
        $out = array(
            'email' => $str($account, 'email_masked'),
            'unverified' => isset($account['email_verified']) && $account['email_verified'] === false,
            'plan' => $str($plan, 'name'),
            'fee' => '',
            'next_tier' => '',
            'features' => array(),
            'ready' => '',
            'missing' => '',
            'held' => '',
            'webhooks_failing' => '',
            'activity' => '',
            'links' => array(),
        );
        if (isset($fees['fee_bps']) && is_numeric($fees['fee_bps'])) {
            $out['fee'] = sprintf($l->get('text_account_fee'), $pct($fees['fee_bps']))
                . ($str($fees, 'tier_name') !== '' ? ' · ' . $str($fees, 'tier_name') : '');
            $next = $arr($fees, 'next_tier');
            if (isset($next['remaining_usd'], $next['fee_bps']) && is_numeric($next['remaining_usd']) && is_numeric($next['fee_bps'])) {
                $out['next_tier'] = sprintf($l->get('text_account_next_tier'), $usd($next['remaining_usd']), $pct($next['fee_bps']));
            }
        }
        foreach ($arr($json, 'features') as $name => $feature) {
            if (!is_array($feature)) continue;
            $out['features'][] = array(
                'name' => ucfirst(str_replace('_', ' ', (string) $name)),
                'unlocked' => !empty($feature['unlocked']),
                'how' => empty($feature['unlocked']) ? $str($feature, 'how_to_unlock') : '',
            );
        }
        $ready = $list($arr($payouts, 'ready_networks'));
        $missing = $list($arr($payouts, 'missing_networks'));
        if ($ready !== '') $out['ready'] = sprintf($l->get('text_account_ready'), $ready);
        if ($missing !== '') $out['missing'] = sprintf($l->get('text_account_missing'), $missing);
        if (count($arr($payouts, 'held'))) $out['held'] = sprintf($l->get('text_account_held'), count($payouts['held']));
        if (!empty($webhooks['failing'])) {
            $out['webhooks_failing'] = sprintf($l->get('text_account_webhooks_failing'), isset($webhooks['failures_24h']) ? (int) $webhooks['failures_24h'] : 0);
        }
        if (isset($activity['payments_30d']) && is_numeric($activity['payments_30d'])) {
            $out['activity'] = sprintf($l->get('text_account_activity_value'), (int) $activity['payments_30d'],
                $usd(isset($activity['volume_30d_usd']) ? $activity['volume_30d_usd'] : 0));
            $last = $str($activity, 'last_payment_at');
            if ($last !== '' && ($t = strtotime($last))) {
                $out['activity'] .= ', ' . sprintf($l->get('text_account_last_payment'), date('Y-m-d', $t));
            }
        }
        $links = $arr($json, 'links');
        foreach (array('dashboard', 'payouts', 'billing', 'customer_emails', 'webhooks') as $link) {
            $href = $str($links, $link);
            if (preg_match('#^https?://#i', $href)) {
                $out['links'][] = array('href' => $href, 'label' => $l->get('text_account_link_' . $link));
            }
        }
        return $out;
    }

    /** group id => translated label. */
    private function groupLabels()
    {
        $labels = array();
        foreach (ReceivifyCoins::GROUPS as $group) {
            $labels[$group] = $this->language->get('text_cat_' . $group);
        }
        return $labels;
    }

    protected function validate()
    {
        if (!$this->user->hasPermission('modify', 'extension/payment/receivify')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }
        if (empty($this->request->post['payment_receivify_api_url'])
            || !filter_var($this->request->post['payment_receivify_api_url'], FILTER_VALIDATE_URL)) {
            $this->error['api_url'] = $this->language->get('error_api_url');
        }
        if (empty($this->request->post['payment_receivify_api_key'])) {
            $this->error['api_key'] = $this->language->get('error_api_key');
        }
        $accent = isset($this->request->post['payment_receivify_accent']) ? trim((string) $this->request->post['payment_receivify_accent']) : '';
        if ($accent !== '' && ReceivifyCoins::colour($accent) === '') {
            $this->error['accent'] = $this->language->get('error_accent');
        }
        $delay = isset($this->request->post['payment_receivify_return_delay']) ? trim((string) $this->request->post['payment_receivify_return_delay']) : '';
        if ($delay !== '' && (!ctype_digit($delay) || (int) $delay > 30)) {
            $this->error['return_delay'] = $this->language->get('error_return_delay');
        }
        $total = isset($this->request->post['payment_receivify_total']) ? trim((string) $this->request->post['payment_receivify_total']) : '';
        if ($total !== '' && (!is_numeric($total) || (float) $total < 0)) {
            $this->error['total'] = $this->language->get('error_total');
        }
        $sort = isset($this->request->post['payment_receivify_sort_order']) ? trim((string) $this->request->post['payment_receivify_sort_order']) : '';
        if ($sort !== '' && !preg_match('/^-?[0-9]+$/', $sort)) {
            $this->error['sort_order'] = $this->language->get('error_sort_order');
        }
        // A field problem: say so at the top too (the page opens the tab with the first one).
        if ($this->error && !isset($this->error['warning'])) {
            $this->error['warning'] = $this->language->get('error_warning');
        }
        return !$this->error;
    }
}
