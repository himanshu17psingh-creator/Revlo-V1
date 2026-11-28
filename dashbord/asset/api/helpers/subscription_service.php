<?php
/* ═══════════════════════════════════════════════════════════
   REVLO — helpers/subscription_service.php
   Shared business logic for plans, Gold seats and activation.
   Used by: web-create-order, web-activate-subscription,
            web-payment-status, razorpay-webhook, index.php
   ═══════════════════════════════════════════════════════════ */

require_once __DIR__ . '/razorpay_gateway.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const REVLO_GOLD_SEATS = 1000;

function revloJson(array $data, int $httpCode = 200): void
{
    http_response_code($httpCode);
    echo json_encode($data);
    exit;
}

function revloResult(string $status, string $message, array $extra = []): array
{
    return array_merge(['status' => $status, 'message' => $message], $extra);
}

function revloToPaise($price): int
{
    return (int)round(((float)$price) * 100);
}

/* ── Plans ───────────────────────────────────────────────── */

function revloFindPlanById(mysqli $conn, int $planId, bool $onlyActive = true): ?array
{
    $sql = "SELECT id, name, tier, billing_period, price, duration_days, vehicle_limit
            FROM plans WHERE id = ? AND tier IS NOT NULL"
         . ($onlyActive ? " AND is_active = 1" : "") . " LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $planId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function revloFindPlanByTier(mysqli $conn, string $tier, string $billing): ?array
{
    $stmt = $conn->prepare(
        "SELECT id, name, tier, billing_period, price, duration_days, vehicle_limit
         FROM plans WHERE tier = ? AND billing_period = ? AND is_active = 1 LIMIT 1"
    );
    $stmt->bind_param('ss', $tier, $billing);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/* ── Gold founding seats ─────────────────────────────────── */
/* A seat = one distinct user with a currently active Gold subscription. */

function revloGoldSeatsTaken(mysqli $conn): int
{
    $res = $conn->query(
        "SELECT COUNT(DISTINCT s.user_id) AS n
         FROM subscriptions s JOIN plans p ON p.id = s.plan_id
         WHERE p.tier = 'gold' AND s.status = 'active' AND s.end_date > NOW()"
    );
    return (int)$res->fetch_assoc()['n'];
}

/** Use in index.php:  $goldSeatsLeft = revloGoldSeatsLeft($conn); */
function revloGoldSeatsLeft(mysqli $conn): int
{
    return max(0, REVLO_GOLD_SEATS - revloGoldSeatsTaken($conn));
}

function revloUserHasActiveGold(mysqli $conn, int $userId): bool
{
    $stmt = $conn->prepare(
        "SELECT 1 FROM subscriptions s JOIN plans p ON p.id = s.plan_id
         WHERE s.user_id = ? AND p.tier = 'gold' AND s.status = 'active' AND s.end_date > NOW() LIMIT 1"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $has = (bool)$stmt->get_result()->fetch_row();
    $stmt->close();
    return $has;
}

/** Latest active subscription, used for the session refresh. */
function revloLoadActiveSubscription(mysqli $conn, int $userId): ?array
{
    $stmt = $conn->prepare(
        "SELECT s.id, s.end_date, p.name AS plan_name, p.tier, p.vehicle_limit
         FROM subscriptions s JOIN plans p ON p.id = s.plan_id
         WHERE s.user_id = ? AND s.status = 'active' AND s.end_date > NOW()
         ORDER BY s.end_date DESC LIMIT 1"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

/* ── Activation (single entry point for browser + webhook) ─ */
/*
 * Safe to call any number of times, from any number of requests, for the same order.
 * Returns ['status' => ..., 'message' => ...] where status is one of:
 *   activated | already      -> success
 *   not_paid                 -> gateway has not captured the payment (yet)
 *   seat_full                -> Gold seats gone; payment was refunded
 *   not_found | mismatch | not_payable | error -> failure
 */
function revloActivateByOrder(mysqli $conn, string $orderId, array $rzpPayment, ?string $signature = null): array
{
    // 1. Our row for this order (the order id binds payment -> user -> plan -> amount)
    $stmt = $conn->prepare("SELECT id, user_id, plan_id, amount, status FROM payments WHERE order_id = ? LIMIT 1");
    $stmt->bind_param('s', $orderId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) return revloResult('not_found', 'Payment record not found.');
    if ($row['status'] === 'paid') {
        return revloResult('already', 'Already activated.', ['user_id' => (int)$row['user_id']]);
    }

    $plan = revloFindPlanById($conn, (int)$row['plan_id'], false);
    if (!$plan) return revloResult('error', 'Plan missing.');

    // 2. Gateway data must match what WE stored, not what the client claims
    $expectedPaise = revloToPaise($row['amount']);
    $rzpPaymentId  = (string)($rzpPayment['id'] ?? '');
    if ($rzpPaymentId === ''
        || ($rzpPayment['order_id'] ?? '') !== $orderId
        || (int)($rzpPayment['amount'] ?? 0) !== $expectedPaise
        || strtoupper((string)($rzpPayment['currency'] ?? '')) !== 'INR') {
        error_log("Revlo: payment/order mismatch for order $orderId");
        return revloResult('mismatch', 'Payment details do not match the order.');
    }

    $gwStatus = (string)($rzpPayment['status'] ?? '');
    if ($gwStatus === 'authorized') {
        $cap = rzpCapturePayment($rzpPaymentId, $expectedPaise);
        if (!$cap['ok']) return revloResult('not_paid', 'Payment is not captured yet.');
        $gwStatus = (string)($cap['data']['status'] ?? '');
    }
    if ($gwStatus !== 'captured') {
        return revloResult('not_paid', 'Payment is not captured yet.');
    }

    // 3. Serialise Gold activations so the 1000-seat limit cannot be oversold
    $isGold = ($plan['tier'] === 'gold');
    if ($isGold) {
        $r = $conn->query("SELECT GET_LOCK('revlo_gold_seats', 10) AS got")->fetch_assoc();
        if ((int)$r['got'] !== 1) return revloResult('error', 'System busy, retrying.');
    }

    $outcome = null;
    try {
        $conn->query("SET TRANSACTION ISOLATION LEVEL READ COMMITTED");
        $conn->begin_transaction();

        // Lock the payment row and re-check its state inside the lock
        $payRow = (int)$row['id'];
        $stmt = $conn->prepare("SELECT id, user_id, status FROM payments WHERE id = ? FOR UPDATE");
        $stmt->bind_param('i', $payRow);
        $stmt->execute();
        $locked = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $userId = (int)$locked['user_id'];

        if ($locked['status'] === 'paid') {
            $conn->rollback();
            $outcome = revloResult('already', 'Already activated.');
        } elseif (!in_array($locked['status'], ['pending', 'abandoned'], true)) {
            $conn->rollback();
            $outcome = revloResult('not_payable', 'This payment can no longer be activated.');
        } elseif ($isGold && !revloUserHasActiveGold($conn, $userId) && revloGoldSeatsTaken($conn) >= REVLO_GOLD_SEATS) {
            $conn->rollback();
            $outcome = revloResult('seat_full', 'All Gold seats are taken. Your payment is being refunded.');
        } else {
            // Same-tier renewal extends from the current end date; a different tier starts now
            $stmt = $conn->prepare(
                "SELECT MAX(s.end_date) AS e FROM subscriptions s JOIN plans p ON p.id = s.plan_id
                 WHERE s.user_id = ? AND s.status = 'active' AND s.end_date > NOW() AND p.tier = ? FOR UPDATE"
            );
            $stmt->bind_param('is', $userId, $plan['tier']);
            $stmt->execute();
            $sameTierEnd = $stmt->get_result()->fetch_assoc()['e'] ?? null;
            $stmt->close();

            // Retire older active subscriptions (the new row carries the remaining time)
            $stmt = $conn->prepare("UPDATE subscriptions SET status = 'expired' WHERE user_id = ? AND status = 'active'");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $stmt->close();

            $days   = (int)$plan['duration_days'];
            $planId = (int)$plan['id'];
            $stmt = $conn->prepare(
                "INSERT INTO subscriptions
                   (user_id, plan_id, start_date, end_date, status, payment_id,
                    razorpay_order_id, razorpay_payment_id, razorpay_signature, renewed_at, created_at)
                 VALUES
                   (?, ?, NOW(), DATE_ADD(GREATEST(NOW(), COALESCE(?, NOW())), INTERVAL ? DAY), 'active', ?,
                    ?, ?, ?, NOW(), NOW())"
            );
            $stmt->bind_param('iisiisss', $userId, $planId, $sameTierEnd, $days, $payRow, $orderId, $rzpPaymentId, $signature);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare(
                "UPDATE payments
                 SET status = 'paid', gateway = 'razorpay', payment_id = ?,
                     razorpay_signature = COALESCE(?, razorpay_signature),
                     paid_at = NOW(), failure_reason = NULL
                 WHERE id = ?"
            );
            $stmt->bind_param('ssi', $rzpPaymentId, $signature, $payRow);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $outcome = revloResult('activated', 'Subscription activated.');
        }
    } catch (Throwable $e) {
        try { $conn->rollback(); } catch (Throwable $x) { /* ignore */ }
        error_log('Revlo: activation failed for order ' . $orderId . ': ' . $e->getMessage());
        $outcome = revloResult('error', 'Activation error.');
    } finally {
        if ($isGold) {
            try { $conn->query("SELECT RELEASE_LOCK('revlo_gold_seats')"); } catch (Throwable $x) { /* ignore */ }
        }
    }

    if ($outcome['status'] === 'seat_full') {
        revloRefundSeatFull($conn, (int)$row['id'], $rzpPaymentId, $expectedPaise);
    }
    $outcome['user_id'] = (int)$row['user_id'];
    return $outcome;
}

function revloRefundSeatFull(mysqli $conn, int $paymentRowId, string $rzpPaymentId, int $paise): void
{
    $refund = rzpRefund($rzpPaymentId, $paise, ['reason' => 'gold_seats_full', 'payment_row_id' => (string)$paymentRowId]);
    $status = $refund['ok'] ? 'refunded' : 'refund_required';   // refund_required = refund manually in the Razorpay dashboard
    if (!$refund['ok']) error_log("Revlo: MANUAL REFUND NEEDED for payment $rzpPaymentId (row $paymentRowId)");

    $stmt = $conn->prepare(
        "UPDATE payments SET status = ?, payment_id = ?, failure_reason = 'Gold seats full' WHERE id = ?"
    );
    $stmt->bind_param('ssi', $status, $rzpPaymentId, $paymentRowId);
    $stmt->execute();
    $stmt->close();
}

/** Called from the refund.processed webhook. Full refunds cancel access. */
function revloMarkRefunded(mysqli $conn, string $rzpPaymentId, int $refundPaise): void
{
    $stmt = $conn->prepare("SELECT id, amount, status FROM payments WHERE payment_id = ? LIMIT 1");
    $stmt->bind_param('s', $rzpPaymentId);
    $stmt->execute();
    $pay = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$pay) return;

    if ($refundPaise < revloToPaise($pay['amount'])) {
        error_log("Revlo: partial refund on payment $rzpPaymentId — review manually");
        return;
    }
    $payRow = (int)$pay['id'];

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("UPDATE payments SET status = 'refunded' WHERE id = ?");
        $stmt->bind_param('i', $payRow);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("UPDATE subscriptions SET status = 'cancelled' WHERE payment_id = ? AND status = 'active'");
        $stmt->bind_param('i', $payRow);
        $stmt->execute();
        $stmt->close();
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

/** Refresh the PHP session so the dashboard unlocks immediately. */
function revloRefreshSession(mysqli $conn, int $userId): void
{
    $sub = revloLoadActiveSubscription($conn, $userId);
    if (!$sub) return;
    $_SESSION['access_allowed']    = true;
    $_SESSION['access_type']       = 'subscribed';
    $_SESSION['plan_name']         = $sub['plan_name'];      // 'Owner' or 'Gold'
    $_SESSION['access_expires']    = $sub['end_date'];
    $_SESSION['trial_days_left']   = null;
    $_SESSION['access_checked_at'] = time();
}