<?php
require_once __DIR__ . '/../controllers/AuthController.php';

$authController = new AuthController();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'POST':
        if (isset($_GET['action'])) {
            $action = $_GET['action'];
            if ($action === 'login') $authController->login();
            elseif ($action === 'register') $authController->register();
            elseif ($action === 'reset-password') $authController->resetPassword();
            elseif ($action === 'verify-email') $authController->forgotPassword();
            else {
                http_response_code(404);
                echo json_encode(['error' => 'Action not found']);
            }
        }
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}
