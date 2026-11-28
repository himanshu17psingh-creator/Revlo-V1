<?php
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../../../db_connect.php';
require_once __DIR__ . '/helpers/subscription-check.php';

$userId = (int) $_SESSION['user_id'];
$access = getUserAccessStatus($conn, $userId);
$quota  = revloVehicleQuota($conn, $userId);

echo json_encode([
    'success'         => true,
    'access_type'     => $access['access_type'],
    'tier'            => $access['tier'],
    'plan_name'       => $access['plan_name'],
    'billing_period'  => $access['billing_period'],
    'expires'         => $access['expires'],
    'trial_days_left' => $access['trial_days_left'],
    'limit'           => $quota['limit'],
    'used'            => $quota['used'],
]);