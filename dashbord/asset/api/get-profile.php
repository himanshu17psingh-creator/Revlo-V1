<?php
session_start();
header("Content-Type: application/json");
require "../../../db_connect.php";

/**
 * AUTH (session OR mobile API)
 */
$user_id = $_SESSION['user_id'] ?? ($_GET['user_id'] ?? null);

if (!$user_id) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

$user_id = (int)$user_id;

/**
 * FETCHing PROFILE
 
 */
$stmt = $conn->prepare("
    SELECT
        name,
        email,
        mobile,
        city,
        driving_license_no,
        driving_license_status
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo json_encode([
        "success" => false,
        "message" => "User not found"
    ]);
    exit;
}

echo json_encode([
    "success" => true,
    "user" => $user
]);
