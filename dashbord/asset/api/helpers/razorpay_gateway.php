<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — helpers/razorpay_gateway.php
   The ONLY file that talks to Razorpay. If the gateway ever
   changes, this is the file to replace.

   razorpay_config.php must define:
     RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET, RAZORPAY_WEBHOOK_SECRET
   ═══════════════════════════════════════════════════════════ */

require_once __DIR__ . '/razorpay_config.php';

function rzpRequest(string $method, string $path, ?array $body = null): array
{
    $ch = curl_init('https://api.razorpay.com/v1' . $path);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT        => 20,
    ];
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($body);
    }
    curl_setopt_array($ch, $opts);
    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($raw === false) {
        error_log('Revlo: Razorpay network error: ' . $err);
        return ['ok' => false, 'http' => 0, 'error' => 'network', 'data' => []];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) $data = [];
    $ok = ($http >= 200 && $http < 300);
    if (!$ok) error_log('Revlo: Razorpay HTTP ' . $http . ' on ' . $method . ' ' . $path . ': ' . $raw);

    return [
        'ok'    => $ok,
        'http'  => $http,
        'error' => $ok ? null : ($data['error']['description'] ?? 'Gateway error'),
        'data'  => $data,
    ];
}

function rzpCreateOrder(int $amountPaise, string $receipt, array $notes): array
{
    return rzpRequest('POST', '/orders', [
        'amount'   => $amountPaise,
        'currency' => 'INR',
        'receipt'  => substr($receipt, 0, 40),
        'notes'    => $notes,
    ]);
}

function rzpFetchPayment(string $paymentId): array
{
    return rzpRequest('GET', '/payments/' . rawurlencode($paymentId));
}

function rzpCapturePayment(string $paymentId, int $amountPaise): array
{
    return rzpRequest('POST', '/payments/' . rawurlencode($paymentId) . '/capture', [
        'amount'   => $amountPaise,
        'currency' => 'INR',
    ]);
}

function rzpRefund(string $paymentId, int $amountPaise, array $notes = []): array
{
    return rzpRequest('POST', '/payments/' . rawurlencode($paymentId) . '/refund', [
        'amount' => $amountPaise,
        'notes'  => $notes,
    ]);
}

/** Checkout signature: HMAC-SHA256(order_id|payment_id, key_secret) */
function rzpVerifyCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
{
    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, RAZORPAY_KEY_SECRET);
    return hash_equals($expected, $signature);
}

/** Webhook signature: HMAC-SHA256(raw body, webhook_secret) */
function rzpVerifyWebhookSignature(string $rawBody, string $signature): bool
{
    if (!defined('RAZORPAY_WEBHOOK_SECRET') || RAZORPAY_WEBHOOK_SECRET === '') {
        error_log('Revlo: RAZORPAY_WEBHOOK_SECRET is not configured');
        return false;
    }
    $expected = hash_hmac('sha256', $rawBody, RAZORPAY_WEBHOOK_SECRET);
    return hash_equals($expected, $signature);
}