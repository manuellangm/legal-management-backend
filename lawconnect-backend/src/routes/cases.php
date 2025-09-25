<?php
require_once __DIR__ . '/../controllers/CaseController.php';

$caseController = new CaseController();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
         $caseController->getAllCases();
        break;
    case 'POST':
        $caseController->createCase();
        break;
    case 'PUT':
        $caseController->updateCase();
        break;
    case 'DELETE':
        if (isset($_GET['id'])) $caseController->deleteCase($_GET['id']);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}
