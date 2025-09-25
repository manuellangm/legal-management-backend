<?php
require_once __DIR__ . '/../config/jwt.php';

function authMiddleware()
{
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';

    if (!$authHeader || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        http_response_code(401);
        echo json_encode(['error' => 'Authorization token not provided']);
        exit();
    }

    $token = $matches[1];

    try {
        $decoded = validateJWT($token); // validateJWT comes from config/jwt.php
        // Attach decoded token info to a global context
        $GLOBALS['user'] = $decoded;
    } catch (Exception $e) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid or expired token', 'message' => $e->getMessage()]);
        exit();
    }
}
