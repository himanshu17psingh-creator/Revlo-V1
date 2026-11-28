<?php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(0);

require_once "../../../db_connect.php";

/*
|--------------------------------------------------------------------------
| STEP 0: Allow only POST requests
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method"
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| STEP 1: Read inputs
|--------------------------------------------------------------------------
*/
$token       = trim($_POST['token'] ?? '');
$newPassword = $_POST['password'] ?? '';

if (!$token || strlen($newPassword) < 6) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid token or password too short"
    ]);
    exit;
}

/*
|--------------------------------------------------------------------------
| STEP 2: Validate token & expiry
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare(
    "SELECT id 
     FROM users 
     WHERE reset_token = ? 
     AND reset_token_expiry > NOW()"
);
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid or expired token"
    ]);
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

/*
|--------------------------------------------------------------------------
| STEP 3: Hash new password
|--------------------------------------------------------------------------
*/
$passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

/*
|--------------------------------------------------------------------------
| STEP 4: Update password & clear token
|--------------------------------------------------------------------------
*/
$update = $conn->prepare(
    "UPDATE users 
     SET password_hash = ?, 
         reset_token = NULL, 
         reset_token_expiry = NULL 
     WHERE id = ?"
);
$update->bind_param("si", $passwordHash, $user['id']);

if (!$update->execute()) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to update password"
    ]);
    exit;
}

$update->close();

// sucess

echo json_encode([
    "success" => true,
    "message" => "Password reset successful"
]);
exit;
