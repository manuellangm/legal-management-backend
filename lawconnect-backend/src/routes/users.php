<?php
require_once __DIR__ . '/../controllers/UserController.php';

$userController = new UserController();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) $userController->getUser($_GET['id']);
        else $userController->getAllUsers();
        break;
    case 'PUT':
        if (isset($_GET['id'])) $userController->updateProfile(($_GET['id']));
        break;
    case 'DELETE':
        if (isset($_GET['id'])) $userController->deleteUser($_GET['id']);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}
