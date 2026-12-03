<?php
/**
 * Receivify for OpenCart — "Receivify payment" on the order (1.5.2).
 *
 * What was paid, kept in `receivify_payment` (one row per order) so no order
 * page calls the API: the order total LOCKED at invoice creation, the crypto
 * amount, symbol and network, every incoming transaction with the explorer
 * URL Receivify returned for its chain (http/https only), confirmations,
 * status, paid time and an honest under/overpaid line. The merge rules are the
 * SDK's (Receivify::orderPayment); this class only stores and renders.
 *
 * The table is created by install() and, for shops upgraded in place without
 * a reinstall, on first use (CREATE TABLE IF NOT EXISTS, once per request).
 */
if (!class_exists('Receivify')) {
    require_once DIR_SYSTEM . 'library/receivify/Receivify.php';
}

class ReceivifyOrderPayment
{
    /** The customer order page event (account/order/info view, after render). */
    const EVENT_CODE = 'receivify_order_info';
    const EVENT_TRIGGER = 'catalog/view/account/order_info/after';
    const EVENT_ACTION = 'extension/payment/receivify/orderInfo';

    /** @var bool */
    private static $tableReady = false;

    public static function ensureTable($db)
    {
        if (self::$tableReady) {
            return;
        }
        $db->query(
            "CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "receivify_payment` ("
            . "`order_id` INT(11) NOT NULL,"
            . "`invoice_id` VARCHAR(64) NOT NULL DEFAULT '',"
            . "`details` MEDIUMTEXT NOT NULL,"
            . "`date_modified` DATETIME NOT NULL,"
            . "PRIMARY KEY (`order_id`)"
            . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;"
        );
        self::$tableReady = true;
    }

    /** The stored details for an order, or null. */
    public static function get($db, $orderId)
    {
        try {
            self::ensureTable($db);
            $q = $db->query("SELECT `details` FROM `" . DB_PREFIX . "receivify_payment` WHERE `order_id` = '" . (int) $orderId . "'");
        } catch (Exception $e) {
            return null;
        }
        $details = $q->num_rows ? json_decode((string) $q->row['details'], true) : null;
        return is_array($details) && isset($details['v']) ? $details : null;
    }

    public static function save($db, $orderId, array $details)
    {
        $json = json_encode($details);
        if ($json === false) {
            return;
        }
        self::ensureTable($db);
        $db->query(
            "INSERT INTO `" . DB_PREFIX . "receivify_payment` SET "
            . "`order_id` = '" . (int) $orderId . "', "
            . "`invoice_id` = '" . $db->escape((string) $details['invoice_id']) . "', "
            . "`details` = '" . $db->escape($json) . "', "
            . "`date_modified` = NOW() "
            . "ON DUPLICATE KEY UPDATE `invoice_id` = VALUES(`invoice_id`), `details` = VALUES(`details`), `date_modified` = NOW()"
        );
    }

    /**
     * The panel labels from a loaded language (keys `text_rcvpay_<label>`,
     * see the extension language files), falling back to the SDK's English.
     */
    public static function labels($language)
    {
        $out = array();
        foreach (Receivify::paymentLabels() as $key => $english) {
            $value = $language->get('text_rcvpay_' . $key);
            $out[$key] = ($value !== '' && $value !== 'text_rcvpay_' . $key) ? html_entity_decode($value, ENT_QUOTES, 'UTF-8') : $english;
        }
        return $out;
    }

    /** The panel (escaped by Receivify::paymentPanelHtml: htmlspecialchars, http(s)-only links). */
    public static function panelHtml(array $details, $language, $headingTag = 'h3')
    {
        return Receivify::paymentPanelHtml($details, self::labels($language), array(
            'heading_tag' => $headingTag,
            'format_date' => function ($iso) {
                $ts = strtotime((string) $iso);
                return $ts === false ? (string) $iso : date('Y-m-d H:i', $ts);
            },
        ));
    }
}
