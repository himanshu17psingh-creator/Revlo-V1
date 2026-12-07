<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../../../db_connect.php';
require_once __DIR__ . '/helpers/subscription-check.php';

$data   = json_decode(file_get_contents('php://input'), true);
$uid    = trim($data['uid']    ?? '');
$mobile = trim($data['mobile'] ?? '');
$name   = trim($data['name']   ?? '');

if (!$uid || !$mobile) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

$mobile = preg_replace('/\D/', '', $mobile);
$mobile = substr($mobile, -10);

if (strlen($mobile) !== 10) {
    echo json_encode(['success' => false, 'message' => 'Invalid mobile number.']);
    exit;
}

// Check if user already exists
$check = $conn->prepare("SELECT id, name FROM users WHERE mobile = ?");
$check->bind_param("s", $mobile);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    // Already registered — log them in
    $check->bind_result($userId, $userName);
    $check->fetch();
    $check->close();

    $_SESSION['user_id']   = $userId;
    $_SESSION['user_name'] = $userName;

    // Write subscription/trial state to session
    $access = getUserAccessStatus($conn, (int)$userId);
    $_SESSION['access_allowed']    = $access['access_allowed'];
    $_SESSION['access_type']       = $access['access_type'];
    $_SESSION['plan_name']         = $access['plan_name'];
    $_SESSION['access_expires']    = $access['expires'];
    $_SESSION['trial_days_left']   = $access['trial_days_left'];
    $_SESSION['access_checked_at'] = time();

    echo json_encode(['success' => true, 'message' => 'Already registered. Logged in.']);
    exit;
}
$check->close();

// New user — insert with 14-day trial


$trial_ends_at = date('Y-m-d H:i:s', strtotime('+30 days'));

$stmt = $conn->prepare(
    "INSERT INTO users (name, mobile, mobile_verified, trial_ends_at, is_trial)
     VALUES (?, ?, 1, ?, 1)"
);
$stmt->bind_param("sss", $name, $mobile, $trial_ends_at);

if ($stmt->execute()) {
    $userId = $stmt->insert_id;
    $stmt->close();

    $_SESSION['user_id']   = $userId;
    $_SESSION['user_name'] = $name;

    // New user always on trial — set directly, no DB re-query needed
    $_SESSION['access_allowed']    = true;
    $_SESSION['access_type']       = 'trial';
    $_SESSION['plan_name']         = null;
    $_SESSION['access_expires']    = $trial_ends_at;
    $_SESSION['trial_days_left']   = 30;
    $_SESSION['access_checked_at'] = time();

    echo json_encode(['success' => true, 'message' => 'Account created successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Registration failed. Try again.']);
}