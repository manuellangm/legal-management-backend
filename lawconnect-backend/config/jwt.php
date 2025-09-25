<?php
require_once __DIR__ . '/../vendor/autoload.php'; // if using firebase/php-jwt via Composer
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

$JWT_SECRET = $_ENV['JWT_SECRET'] ?? 'your_super_secret_key_here';
$JWT_ALGO = 'HS256';

// Function to generate JWT
function generateJWT($userId, $email, $role)
{
    global $JWT_SECRET, $JWT_ALGO;
    $issuedAt = time();
    $expire = $issuedAt + (60 * 60 * 24); // 24 hours validity

    $payload = [
        'iat' => $issuedAt,
        'exp' => $expire,
        'sub' => $userId,
        'email' => $email,
        'role' => $role
    ];

    return JWT::encode($payload, $JWT_SECRET, $JWT_ALGO);
}

// Function to validate JWT
function validateJWT($token)
{
    global $JWT_SECRET, $JWT_ALGO;
    try {
        $decoded = JWT::decode($token, new Key($JWT_SECRET, $JWT_ALGO));
        return (array) $decoded; // return as associative array
    } catch (Exception $e) {
        throw new Exception('Invalid token: ' . $e->getMessage());
    }
}
