<?php
session_start();
header("Content-Type: application/json");
require "../../../db_connect.php";

/* ---------- AUTH ---------- */

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$user_id = (int) $_SESSION['user_id'];

/* ---------- INPUT ---------- */

$name   = trim($_POST['name'] ?? '');
$email  = trim($_POST['email'] ?? '');
$mobile = trim($_POST['mobile'] ?? '');
$city   = trim($_POST['city'] ?? '');
$dl     = trim($_POST['driving_license_no'] ?? '');

/* ---------- VALIDATION ---------- */

if ($name === '' || $email === '') {
    echo json_encode([
        "success" => false,
        "message" => "Name and email are required"
    ]);
    exit;
}

/* ---------- UPDATE ---------- */

$stmt = $conn->prepare(
    "UPDATE users
     SET name = ?, email = ?, mobile = ?, city = ?, driving_license_no = ?
     WHERE id = ?"
);

$stmt->bind_param(
    "sssssi",
    $name,
    $email,
    $mobile,
    $city,
    $dl,
    $user_id
);

if (!$stmt->execute()) {
    echo json_encode([
        "success" => false,
        "message" => "Update failed"
    ]);
    exit;
}

echo json_encode(["success" => true]);
