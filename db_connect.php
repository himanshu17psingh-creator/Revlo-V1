

<?php

require_once __DIR__ . '/config.php';

date_default_timezone_set('Asia/Kolkata');

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "revlo_db";
$port       = 3306;

// connection to db

$conn = new mysqli($servername, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    echo json_encode([
        "success" => false,
        "message" => "Database connection failed"
    ]);
    exit;
}

$conn->query("SET time_zone = '+05:30'");
$conn->set_charset("utf8mb4");



