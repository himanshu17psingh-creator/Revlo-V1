<?php
header("Content-Type: application/json; charset=UTF-8");
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . "/../../../db_connect.php";

/* =========================
   AUTH (WEB + MOBILE)
========================= */
$user_id = $_SESSION['user_id'] ?? ($_GET['user_id'] ?? null);

if (!$user_id) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

$user_id = (int)$user_id;

/* =========================
   FETCH USER
========================= */
$stmt = $conn->prepare("
    SELECT name, profile_image
    FROM users
    WHERE id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo json_encode([
        "success" => false,
        "message" => "User not found"
    ]);
    exit;
}

$BASE_URL = "http://192.168.0.112/rev";

echo json_encode([
  "success" => true,
  "data" => [
    "name" => $user['name'],
    "profile_image" => $user['profile_image']
      ? $BASE_URL . "/" . $user['profile_image']
      : null
    
  ]
]);


