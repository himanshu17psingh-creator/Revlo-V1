<?php
/* ═══════════════════════════════════════════════════════
   REVLO — subscription-check.php
   Single source of truth for "is this user allowed in?"

   Called by: login.php (writes to session)
              dashboard.php (reads session, re-validates
              once per hour to catch mid-session expiry)

   Returns an array — never echoes anything.
   ═══════════════════════════════════════════════════════ */
//    for the trial limitation
if (!defined('REVLO_TRIAL_VEHICLE_LIMIT')) define('REVLO_TRIAL_VEHICLE_LIMIT', 3);

function getUserAccessStatus(mysqli $conn, int $user_id): array {

    // ── 1. Check for active subscription first ──
    $sql = "SELECT s.id, s.end_date, p.name AS plan_name, p.tier, p.billing_period, p.vehicle_limit
            FROM subscriptions s
            JOIN plans p ON p.id = s.plan_id
            WHERE s.user_id = ?
              AND s.status   = 'active'
              AND s.end_date > NOW()
            ORDER BY s.end_date DESC
            LIMIT 1";

    $stmt = $conn->prepare($sql);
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

            'tier'            => $sub['tier'] ?: strtolower($sub['plan_name']),
            'billing_period'  => $sub['billing_period'],
            'vehicle_limit'   => $sub['vehicle_limit'] !== null ? (int)$sub['vehicle_limit'] : 3,
        ];
    }

    // ── 2. No active subscription — check trial ──
    $sql = "SELECT trial_ends_at FROM users
            WHERE id = ? LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && $user['trial_ends_at'] && strtotime($user['trial_ends_at']) > time()) {
        $days_left = (int) ceil(
            (strtotime($user['trial_ends_at']) - time()) / 86400
        );
        return [
            'access_allowed'  => true,
            'access_type'     => 'trial',
            'plan_name'       => null,
            'expires'         => $user['trial_ends_at'],
            'trial_days_left' => $days_left,
            'tier'            => 'trial',
            'billing_period'  => null,
            'vehicle_limit'   => REVLO_TRIAL_VEHICLE_LIMIT,
        ];
    }

    // ── 3. Nothing valid — access denied ──
    return [
        'access_allowed'  => false,
        'access_type'     => 'expired',
        'plan_name'       => null,
        'expires'         => null,
        'trial_days_left' => null,
        'tier'            => null,
        'billing_period'  => null,
        'vehicle_limit'   => null,
    ];
}
// for the limit vehicles 
/* ── Vehicle quota: one place that answers "can this user add a vehicle?" ── */

function revloVehicleQuota(mysqli $conn, int $user_id): array {

    $access = getUserAccessStatus($conn, $user_id);

    $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM vehicles WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $used = (int) $stmt->get_result()->fetch_assoc()['n'];
    $stmt->close();

    $limit  = $access['vehicle_limit'];
    $canAdd = $access['access_allowed'] && $limit !== null && $used < $limit;

    return [
        'limit'       => $limit,
        'used'        => $used,
        'can_add'     => $canAdd,
        'access_type' => $access['access_type'],
    ];
}