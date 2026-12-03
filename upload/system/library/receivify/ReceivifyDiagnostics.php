<?php
/**
 * "Test connection" for a Receivify integration: is the API reachable, does the
 * saved API key work, which coins can the account settle right now, and does
 * the webhook secret look like one.
 *
 * The same run() ships in the plain-PHP example (integrations/plain-php), which
 * also has a debug log() there. It uses curl directly because the vendored SDK has no
 * call for GET /api/v1/settings.
 *
 *   $r = ReceivifyDiagnostics::run($apiUrl, $apiKey, $webhookSecret, $previousSecret);
 *   $r['ok']        bool    every required check passed
 *   $r['checks']    array   each: label, ok (bool), detail (string)
 *   $r['account']   array   email, display_currency, fee_bps (when the key works)
 *   $r['live']      array   symbols the account can settle right now
 *
 * Never returns or logs the key or the secrets — only whether they work.
 */
if (!defined('DIR_SYSTEM')) exit;

class ReceivifyDiagnostics
{
    /** whsec_ + 24 random bytes in base64url (32 characters). Older secrets may differ in length. */
    const SECRET_PATTERN = '/^whsec_[A-Za-z0-9_-]{20,}$/';

    public static function run($apiUrl, $apiKey, $secret = '', $previousSecret = '')
    {
        $apiUrl = rtrim(trim((string) $apiUrl), '/');
        $out = array('ok' => true, 'checks' => array(), 'account' => array(), 'live' => array());

        // 1. The URL itself.
        if (!filter_var($apiUrl, FILTER_VALIDATE_URL)) {
            self::add($out, 'API URL', false, 'Not a valid URL.');
            return $out;
        }
        if (strpos($apiUrl, 'https://') !== 0) {
            self::add($out, 'API URL', false, 'Use https:// — the API key would travel in clear text.');
        } else {
            self::add($out, 'API URL', true, $apiUrl);
        }

        // 2. The API key, against an authenticated read-only endpoint.
        if (trim((string) $apiKey) === '') {
            self::add($out, 'API key', false, 'No API key saved.');
        } else {
            $res = self::get($apiUrl . '/api/v1/settings', $apiKey);
            if ($res['error'] !== '') {
                self::add($out, 'API key', false, 'Could not reach Receivify: ' . $res['error']);
            } elseif ($res['status'] === 401) {
                self::add($out, 'API key', false, 'Receivify rejected the key (401). Check it in your dashboard → API keys.');
            } elseif ($res['status'] !== 200 || !is_array($res['json'])) {
                self::add($out, 'API key', false, 'Unexpected answer from Receivify (HTTP ' . $res['status'] . ').');
            } else {
                $j = $res['json'];
                $out['account'] = array(
                    'email' => isset($j['email']) ? (string) $j['email'] : '',
                    'display_currency' => isset($j['display_currency']) ? (string) $j['display_currency'] : '',
                    'fee_bps' => isset($j['fee_bps']) ? (int) $j['fee_bps'] : null,
                );
                self::add($out, 'API key', true, 'Connected as ' . ($out['account']['email'] !== '' ? $out['account']['email'] : 'your account')
                    . ($out['account']['display_currency'] !== '' ? ' (' . $out['account']['display_currency'] . ')' : ''));
            }
        }

        // 3. Coins the account can settle right now (public endpoint).
        $res = self::get($apiUrl . '/api/v1/assets', '');
        if ($res['status'] === 200 && is_array($res['json']) && isset($res['json']['data']) && is_array($res['json']['data'])) {
            foreach ($res['json']['data'] as $a) {
                if (!empty($a['symbol']) && !empty($a['live'])) $out['live'][] = strtolower((string) $a['symbol']);
            }
            self::add($out, 'Coins', count($out['live']) > 0, count($out['live'])
                ? 'Live now: ' . strtoupper(implode(', ', $out['live']))
                : 'No coin can settle right now.');
        } else {
            self::add($out, 'Coins', false, 'Could not read GET /api/v1/assets' . ($res['error'] !== '' ? ': ' . $res['error'] : ' (HTTP ' . $res['status'] . ').'));
        }

        // 4. Webhook secret format (we cannot check the value itself without a signed delivery).
        $secret = trim((string) $secret);
        if ($secret === '') {
            self::add($out, 'Webhook secret', false, 'Not set — every webhook will be rejected.');
        } elseif (!preg_match(self::SECRET_PATTERN, $secret)) {
            self::add($out, 'Webhook secret', false, 'Does not look like a Receivify secret (whsec_ followed by 32 characters).');
        } else {
            self::add($out, 'Webhook secret', true, 'Format OK. Send a test webhook from the dashboard to confirm the value.');
        }
        $previousSecret = trim((string) $previousSecret);
        if ($previousSecret !== '' && !preg_match(self::SECRET_PATTERN, $previousSecret)) {
            self::add($out, 'Previous webhook secret', false, 'Does not look like a Receivify secret. Clear it if no rotation is in progress.');
        }
        return $out;
    }

    /**
     * The "Your Receivify account" summary (GET /api/v1/account), or null on
     * anything unexpected: no key, bad URL, transport error, non-200, not JSON.
     * Callers render nothing for null (fail soft).
     */
    public static function account($apiUrl, $apiKey)
    {
        $apiUrl = rtrim(trim((string) $apiUrl), '/');
        $apiKey = trim((string) $apiKey);
        if ($apiKey === '' || !filter_var($apiUrl, FILTER_VALIDATE_URL)) return null;
        $res = self::get($apiUrl . '/api/v1/account', $apiKey);
        if ($res['error'] !== '' || $res['status'] !== 200 || !is_array($res['json'])) return null;
        return $res['json'];
    }

    private static function add(&$out, $label, $ok, $detail)
    {
        $out['checks'][] = array('label' => $label, 'ok' => (bool) $ok, 'detail' => (string) $detail);
        if (!$ok) $out['ok'] = false;
    }

    /** A GET with an optional Bearer key. Returns status, decoded json (or null) and a transport error string. */
    private static function get($url, $apiKey)
    {
        if (!function_exists('curl_init')) {
            return array('status' => 0, 'json' => null, 'error' => 'the PHP curl extension is not installed');
        }
        $headers = array('Accept: application/json');
        if ($apiKey !== '') $headers[] = 'Authorization: Bearer ' . $apiKey;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'receivify-diagnostics');
        $body = curl_exec($ch);
        $error = $body === false ? curl_error($ch) : '';
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $json = is_string($body) ? json_decode($body, true) : null;
        return array('status' => $status, 'json' => is_array($json) ? $json : null, 'error' => $error);
    }
}
