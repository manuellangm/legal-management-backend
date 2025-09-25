<?php
require_once __DIR__ . '/../controllers/DocumentController.php';

$documentController = new DocumentController();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $documentController->getDocuments();
        break;
    case 'POST':
        $documentController->uploadDocument();
        break;
    case 'DELETE':
        if (isset($_GET['id'])) $documentController->deleteDocument($_GET['id']);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}
