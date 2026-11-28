<?php

require_once __DIR__ . '/../../../../vendor/autoload.php';



use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTHelper {

    private static $secret_key = "revlo_super_secret_key_change_this_123456";
    private static $issuer = "revlo_api";

    // Generate JWT Token
    public static function generateToken($userId) {

        $payload = [
            "iss" => self::$issuer,
            "iat" => time(),
            "exp" => time() + (60 * 60 * 24 * 7), // 7 days
            "user_id" => $userId
        ];

        return JWT::encode($payload, self::$secret_key, 'HS256');
    }

    // Verify JWT Token
    public static function verifyToken($token) {

        try {
            return JWT::decode($token, new Key(self::$secret_key, 'HS256'));
        } catch (Exception $e) {

            return null;
        }
    }
}