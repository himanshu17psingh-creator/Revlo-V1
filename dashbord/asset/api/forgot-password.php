<?php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(0);

require_once "../../../db_connect.php";

/**
 * STEP 1: Read email input
 */
$email = trim($_POST['email'] ?? '');

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        "success" => false,
        "message" => "Valid email required"
    ]);
    exit;
}

/**
 * STEP 2: Check if user exists
 */
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "No account found with this email"
    ]);
    exit;
}

$user = $result->fetch_assoc();

/**
 * STEP 3: Generate secure reset token
 */
$token  = bin2hex(random_bytes(32));

$expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));


/**
 * STEP 4: Save token & expiry
 */
$update = $conn->prepare(
    "UPDATE users 
     SET reset_token = ?, reset_token_expiry = ? 
     WHERE id = ?"
);
$update->bind_param("ssi", $token, $expiry, $user['id']);
$update->execute();

/**
 * STEP 5: DEV MODE RESPONSE
 * (Email sending will be added later)
 */
echo json_encode([
    "success" => true,
    "message" => "Password reset link sent (DEV MODE)",
    "token"   => $token
]);
exit;
