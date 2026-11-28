<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — api/web-create-order.php
   Location: /rev/dashbord/asset/api/web-create-order.php

   Request  (JSON POST, header X-CSRF-Token):
     { plan_id: int }                      -- or --
     { tier: "owner"|"gold", billing: "monthly"|"yearly" }

   Response:
     { success: true, key_id, razorpay_order_id, amount, internal_order_id, plan_name, reused }
     { success: false, message, code? }     code = "gold_full" when seats are gone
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
session_write_close();   // do not hold the session lock during the gateway call

try {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) $body = [];

    // ── Resolve the plan (price ALWAYS comes from the database) ──
    $plan   = null;
    $planId = (int)($body['plan_id'] ?? 0);
    if ($planId > 0) {
        $plan = revloFindPlanById($conn, $planId);
    } else {
        $tier    = strtolower(trim((string)($body['tier'] ?? '')));
        $billing = strtolower(trim((string)($body['billing'] ?? '')));
        if (in_array($tier, ['owner', 'gold'], true) && in_array($billing, ['monthly', 'yearly'], true)) {
            $plan = revloFindPlanByTier($conn, $tier, $billing);
        }
    }
    if (!$plan) {
        revloJson(['success' => false, 'message' => 'Plan not found'], 404);
    }
    $planId      = (int)$plan['id'];
    $amountPaise = revloToPaise($plan['price']);
    if ($amountPaise < 100) {
        revloJson(['success' => false, 'message' => 'Invalid plan price'], 500);
    }

    // for the guard 
    // ── One active plan at a time: no switching tier until the current plan ends ──
$stmt = $conn->prepare(
    "SELECT p.tier, s.end_date
     FROM subscriptions s JOIN plans p ON p.id = s.plan_id
     WHERE s.user_id = ? AND s.status = 'active' AND s.end_date > NOW()
     ORDER BY s.end_date DESC LIMIT 1"
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$cur = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($cur && $cur['tier'] !== null && $cur['tier'] !== $plan['tier']) {
    $until = date('d M Y', strtotime($cur['end_date']));
    revloJson([
        'success' => false,
        'code'    => 'plan_active',
        'message' => 'You already have an active ' . ucfirst($cur['tier'])
                   . ' plan until ' . $until . '. You can switch plans after it ends.',
    ], 409);
}

    // ── Gold: stop before taking money if no seat is left ──
    if ($plan['tier'] === 'gold'
        && !revloUserHasActiveGold($conn, $userId)
        && revloGoldSeatsLeft($conn) <= 0) {
        revloJson(['success' => false, 'code' => 'gold_full',
                   'message' => 'All Gold seats are taken. Join the waitlist.'], 409);
    }

    // ── Light rate limit: 10 orders / hour / user ──
    $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM payments WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $recent = (int)$stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();
    if ($recent >= 10) {
        revloJson(['success' => false, 'message' => 'Too many attempts. Please try again later.'], 429);
    }

    // ── Reuse a fresh pending order for the same plan (avoids piles of orphan orders) ──
    $stmt = $conn->prepare(
        "SELECT id, order_id, amount FROM payments
         WHERE user_id = ? AND plan_id = ? AND status = 'pending' AND order_id IS NOT NULL
           AND created_at > (NOW() - INTERVAL 30 MINUTE)
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->bind_param('ii', $userId, $planId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing && revloToPaise($existing['amount']) === $amountPaise) {
        revloJson([
            'success'           => true,
            'key_id'            => RAZORPAY_KEY_ID,
            'razorpay_order_id' => $existing['order_id'],
            'amount'            => $amountPaise,
            'internal_order_id' => (int)$existing['id'],
            'plan_name'         => $plan['name'],
            'reused'            => true,
        ]);
    }

    // ── New pending payment row ──
    $price = (string)$plan['price'];
    $stmt  = $conn->prepare(
        "INSERT INTO payments (user_id, plan_id, amount, currency, gateway, status, created_at)
         VALUES (?, ?, ?, 'INR', 'razorpay', 'pending', NOW())"
    );
    $stmt->bind_param('iis', $userId, $planId, $price);
    $stmt->execute();
    $paymentRowId = (int)$stmt->insert_id;
    $stmt->close();

    // ── Razorpay order ──
    $order = rzpCreateOrder($amountPaise, 'rv_' . $paymentRowId . '_' . time(), [
        'user_id'        => (string)$userId,
        'plan_id'        => (string)$planId,
        'payment_row_id' => (string)$paymentRowId,
    ]);

    if (!$order['ok'] || empty($order['data']['id'])) {
        $reason = substr((string)($order['error'] ?? 'Order creation failed'), 0, 250);
        $stmt = $conn->prepare("UPDATE payments SET status = 'failed', failure_reason = ? WHERE id = ?");
        $stmt->bind_param('si', $reason, $paymentRowId);
        $stmt->execute();
        $stmt->close();
        revloJson(['success' => false, 'message' => 'Could not reach the payment gateway. Please try again.'], 502);
    }

    $rzpOrderId = (string)$order['data']['id'];
    $stmt = $conn->prepare("UPDATE payments SET order_id = ? WHERE id = ?");
    $stmt->bind_param('si', $rzpOrderId, $paymentRowId);
    $stmt->execute();
    $stmt->close();

    revloJson([
        'success'           => true,
        'key_id'            => RAZORPAY_KEY_ID,
        'razorpay_order_id' => $rzpOrderId,
        'amount'            => $amountPaise,
        'internal_order_id' => $paymentRowId,
        'plan_name'         => $plan['name'],
        'reused'            => false,
    ]);

} catch (Throwable $e) {
    error_log('Revlo: create-order failed: ' . $e->getMessage());
    revloJson(['success' => false, 'message' => 'Something went wrong. Please try again.'], 500);
}