<?php

require_once __DIR__ . '/jwt_helper.php';

function authenticate() {

    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';

    if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
        echo json_encode(["success" => false, "message" => "Unauthorized"]);
        exit;
    }

    $token = str_replace('Bearer ', '', $authHeader);

    try {
        $decoded = JWTHelper::verifyToken($token);
        return $decoded->user_id;
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Invalid or expired token"]);
        exit;
    }
}