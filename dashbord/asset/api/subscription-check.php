<?php
/* ═══════════════════════════════════════════════════════
   REVLO — subscription-check.php
   Single source of truth for "is this user allowed in?"

   Used by:
     - login-user.php  (writes result to $_SESSION on login)
     - save-user.php   (writes result to $_SESSION on register)
     - dashboard.php   (re-validates once per hour)

   Never echoes anything. Always returns an array.
   Uses $conn (mysqli) passed in — no new DB connection.
   ═══════════════════════════════════════════════════════ */

function getUserAccessStatus(mysqli $conn, int $user_id): array {

    // ── 1. Active subscription takes priority ──
    $stmt = $conn->prepare("
        SELECT s.id, s.end_date, p.name AS plan_name
        FROM subscriptions s
        JOIN plans p ON p.id = s.plan_id
        WHERE s.user_id = ?
          AND s.status   = 'active'
          AND s.end_date > NOW()
        ORDER BY s.end_date DESC
        LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $sub = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($sub) {
        return [
            'access_allowed'  => true,
            'access_type'     => 'subscribed',
            'plan_name'       => $sub['plan_name'],
            'expires'         => $sub['end_date'],
            'trial_days_left' => null,
        ];
    }

    // ── 2. No active subscription — check trial ──
    $stmt = $conn->prepare("
        SELECT trial_ends_at
        FROM users
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && !empty($user['trial_ends_at'])
        && strtotime($user['trial_ends_at']) > time()) {

        $days_left = (int) ceil(
            (strtotime($user['trial_ends_at']) - time()) / 86400
        );

        return [
            'access_allowed'  => true,
            'access_type'     => 'trial',
            'plan_name'       => null,
            'expires'         => $user['trial_ends_at'],
            'trial_days_left' => $days_left,
        ];
    }

    // ── 3. Nothing valid — block access ──
    return [
        'access_allowed'  => false,
        'access_type'     => 'expired',
        'plan_name'       => null,
        'expires'         => null,
        'trial_days_left' => null,
    ];
}