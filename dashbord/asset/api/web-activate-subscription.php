<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/web-activate-subscription.php
   Location: /rev/dashbord/asset/api/web-activate-subscription.php

   Called by the Razorpay Checkout success handler.
   Request shape is unchanged (plan_id / internal_order_id are ignored:
   the server trusts only its own payment row, found by order id).

   Request (JSON POST, header X-CSRF-Token):
     { razorpay_order_id, razorpay_payment_id, razorpay_signature }

   Response:
     { success: true }
     { success: false, pending: true, message }   -> keep polling web-payment-status.php
     { success: false, message }
   ═══════════════════════════════════════════════════════════ */

header('Content-Type: application/json');
header('Cache-Control: no-store');
date_default_timezone_set('Asia/Kolkata');
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$csrfHeader  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$csrfSession = $_SESSION['csrf_token'] ?? '';
if (!$csrfSession || !hash_equals($csrfSession, $csrfHeader)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid request token']);
    exit;
}

require_once '../../../db_connect.php';
require_once 'helpers/subscription_service.php';

$userId = (int)$_SESSION['user_id'];

try {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) $body = [];

    $rzpOrderId   = trim((string)($body['razorpay_order_id']   ?? ''));
    $rzpPaymentId = trim((string)($body['razorpay_payment_id'] ?? ''));
    $rzpSignature = trim((string)($body['razorpay_signature']  ?? ''));

    if ($rzpOrderId === '' || $rzpPaymentId === '' || $rzpSignature === '') {
        revloJson(['success' => false, 'message' => 'Missing required fields'], 400);
    }

    // 1. Signature proves Razorpay issued this (order, payment) pair
    if (!rzpVerifyCheckoutSignature($rzpOrderId, $rzpPaymentId, $rzpSignature)) {
        error_log("Revlo: signature mismatch user $userId order $rzpOrderId");
        revloJson(['success' => false, 'message' => 'Payment verification failed. Contact support.'], 400);
    }

    // 2. The order must be OURS and belong to THIS user
    $stmt = $conn->prepare("SELECT id FROM payments WHERE order_id = ? AND user_id = ? LIMIT 1");
    $stmt->bind_param('si', $rzpOrderId, $userId);
    $stmt->execute();
    $own = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$own) {
        error_log("Revlo: order $rzpOrderId not owned by user $userId");
        revloJson(['success' => false, 'message' => 'Payment record not found. Contact support.'], 404);
    }

    // 3. Ask Razorpay what really happened (status, amount, order)
    $fetch = rzpFetchPayment($rzpPaymentId);
    if (!$fetch['ok']) {
        // Gateway hiccup: the webhook will finish the job; tell the page to poll
        revloJson(['success' => false, 'pending' => true,
                   'message' => 'We are confirming your payment. This page will update shortly.']);
    }

    // 4. Single shared, idempotent, transactional activation
    $result = revloActivateByOrder($conn, $rzpOrderId, $fetch['data'], $rzpSignature);

    switch ($result['status']) {
        case 'activated':
        case 'already':
            revloRefreshSession($conn, $userId);
            revloJson(['success' => true]);

        case 'not_paid':
            revloJson(['success' => false, 'pending' => true,
                       'message' => 'Your payment is still being confirmed.']);

        case 'seat_full':
            revloJson(['success' => false, 'code' => 'gold_full', 'message' => $result['message']]);

        default:
            revloJson(['success' => false,
                       'message' => 'We could not activate your plan. If money was deducted, contact support with payment ID: ' . $rzpPaymentId]);
    }

} catch (Throwable $e) {
    error_log('Revlo: activate-subscription failed: ' . $e->getMessage());
    revloJson(['success' => false, 'pending' => true,
               'message' => 'We are confirming your payment. This page will update shortly.'], 500);
}