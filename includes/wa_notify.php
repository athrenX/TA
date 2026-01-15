<?php
/**
 * WhatsApp notification helper (optional)
 *
 * Usage:
 *  - Configure one of the supported providers in `includes/config.php` (see README comments):
 *      - WA_ENABLED = true
 *      - WA_PROVIDER = 'custom'  // a custom HTTP endpoint that accepts POST {to, message, media_url}
 *      - WA_API_URL = 'https://example.com/wa-send'
 *      - WA_API_TOKEN = 'secret-token'
 *
 *  - Then call send_whatsapp_notification($to, $message, $media_url)
 *
 * This helper will attempt a cURL POST. If no configuration is present it will return false.
 */

if (!function_exists('send_whatsapp_notification')) {
    function send_whatsapp_notification(string $to, string $message, string $media_url = null) {
        // Load config constants if not already loaded
        if (!(defined('WA_ENABLED') && constant('WA_ENABLED'))) {
            error_log("WA: disabled or not configured");
            return false;
        }

        $apiUrl = defined('WA_API_URL') ? constant('WA_API_URL') : null;
        $apiToken = defined('WA_API_TOKEN') ? constant('WA_API_TOKEN') : null;

        if (!$apiUrl) {
            error_log("WA: WA_API_URL not set");
            return false;
        }

        $payload = ['to' => $to, 'message' => $message];
        if ($media_url) { $payload['media_url'] = $media_url; }

        $ch = curl_init($apiUrl);
        $headers = ['Accept: application/json', 'Content-Type: application/json'];
        if ($apiToken) { $headers[] = 'Authorization: Bearer ' . $apiToken; }

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false) {
            error_log("WA: cURL error: " . $err);
            return false;
        }

        // Return decoded response when HTTP 200-299, otherwise false
        if ($httpCode >= 200 && $httpCode < 300) {
            $decoded = json_decode($resp, true);
            return $decoded ?: true;
        }

        error_log("WA: Unexpected HTTP code $httpCode, resp: $resp");
        return false;
    }
}
