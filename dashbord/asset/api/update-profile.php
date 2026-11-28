<?php
header("Content-Type: application/json");
require "../../../db_connect.php";

/**
 * READ JSON BODY
 */
$input = json_decode(file_get_contents("php://input"), true);

/**
 * AUTH
 */
$user_id = $input['user_id'] ?? null;

if (!$user_id) {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

/** ✅ CORRECT: CAST TO INT */
$user_id = (int)$user_id;

/**
 * INPUTS
 */
$name   = trim($input['name'] ?? '');
$mobile = trim($input['mobile'] ?? '');
$city   = trim($input['city'] ?? '');
$dl     = trim($input['driving_license_no'] ?? '');

/**
 * VALIDATION
 */
if ($name === '' || $mobile === '' || $city === '') {
    echo json_encode([
        "success" => false,
        "message" => "Required fields missing"
    ]);
    exit;
}

/**
 * UPDATE USER
 */
if ($dl !== '') {
    $stmt = $conn->prepare("
        UPDATE users
        SET
            name = ?,
            mobile = ?,
            city = ?,
            driving_license_no = ?,
            driving_license_status = 'pending'
        WHERE id = ?
    ");
    $stmt->bind_param("ssssi", $name, $mobile, $city, $dl, $user_id);
} else {
    $stmt = $conn->prepare("
        UPDATE users
        SET
            name = ?,
            mobile = ?,
            city = ?
        WHERE id = ?
    ");
    $stmt->bind_param("sssi", $name, $mobile, $city, $user_id);
}

if (!$stmt->execute()) {
    echo json_encode([
        "success" => false,
        "message" => "Failed to update profile"
    ]);
    exit;
}

echo json_encode([
    "success" => true
]);
