<?php
header("Content-Type: application/json");
ini_set('display_errors', 0);
error_reporting(E_ALL);

session_start();
require_once "../../../db_connect.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method"
    ]);
    exit;
}

// Identifier = email OR mobile

$identifier = trim($_POST['email'] ?? '');
$password   = $_POST['password'] ?? '';

if ($identifier === '' || $password === '') {
    echo json_encode([
        "success" => false,
        "message" => "Email/mobile and password required"
    ]);
    exit;
}

//  Email OR Mobile login

$sql = "
    SELECT id, name, password_hash
    FROM users
    WHERE email = ? OR mobile = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $identifier, $identifier);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid credentials"
    ]);
    exit;
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password_hash'])) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid credentials"
    ]);
    exit;
}

//  Login success

$_SESSION['user_id']   = $user['id'];
$_SESSION['user_name'] = $user['name'];

echo json_encode([
    "success" => true,
    "user_id" => (int)$user['id'],
    "name"    => $user['name']
]);
