<?php
// Enable error reporting for development
ini_set('display_errors', 1);
error_reporting(E_ALL);

// CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Load environment variables and autoload
require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

// Include all controllers
require_once __DIR__ . '/../src/controllers/UserController.php';
require_once __DIR__ . '/../src/controllers/AuthController.php';
require_once __DIR__ . '/../src/controllers/LawyerController.php';
require_once __DIR__ . '/../src/controllers/AppointmentController.php';
require_once __DIR__ . '/../src/controllers/CaseController.php';
require_once __DIR__ . '/../src/controllers/DocumentController.php';

// Helper to check ID for update/delete requests
function checkId($id)
{
    if (!$id) {
        echo json_encode(['status' => 'error', 'message' => 'ID is required']);
        exit;
    }
}

// Get request method and parameters
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$id     = $_GET['id'] ?? null;

// Get JSON body as array
$input = json_decode(file_get_contents('php://input'), true);

// Router logic
switch ($method) {
    case 'GET':
        switch ($action) {
            case 'users':
                UserController::getAllUsers();
                break;
            case 'user':
                checkId($id);
                UserController::getUser($id);
                break;
            case 'lawyers':
                LawyerController::getAllLawyersWithAvailability();
                break;
            case 'lawyers_by_specialty':
                AppointmentController::getLawyersBySpecialty();
                break;
            case 'appointment_by_month':
                AppointmentController::getAppointmentsPerMonth();
                break;
            case 'appointments':
                AppointmentController::getAllAppointments();
                break;
            case 'lawyerAppointment':
                checkId($id);
                AppointmentController::getLawyerAppointments($id);
                break;
            case 'lawyer_cases':
                checkId($id);
                CaseController::getLawyerCases($id);
                break;
            case 'getClientCases':
                checkId($id);
                CaseController::getClientCases($id);
                break;
            case 'getClientAppointment':
                checkId($id);
                AppointmentController::getClientAppointment($id);
                break;
            case 'clientMonthlyAppointment':
                checkId($id);
                AppointmentController::clientMonthlyAppointment($id);
                break;
            case 'document_lawyer':
                checkId($id);
                DocumentController::getDocuments($id);
                break;
            case 'get_availability':
                checkId($id);
                LawyerController::getAvailability($id);
                break;
            default:
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Invalid GET action']);
        }
        break;

    case 'POST':
        switch ($action) {
            case 'register':
                AuthController::register();
                break;
            case 'login':
                AuthController::login();
                break;
            case 'forgot-password':
                AuthController::forgotPassword();
                break;
            case 'code-verification':
                // AuthController::codeVerification();
                break;
            case 'reset-password':
                AuthController::resetPassword();
                break;
            case 'documents':
                DocumentController::uploadDocument();
                break;
            case 'set_availability':
                LawyerController::setAvailability();
                break;
            case 'createCase':
                CaseController::createCase();
                break;
            case 'delete_availability':
                LawyerController::deleteAvailability();
                break;
            case 'lawyer_request_account':
                LawyerController::registerLawyer();
                break;
            default:
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Invalid POST action']);
        }
        break;

    case 'PUT':
        switch ($action) {
            case 'updateUser':
                checkId($id);
                UserController::updateProfile(intval($id));
                break;
            case 'caseUpdate':
                CaseController::updateCase();
                break;
            default:
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Invalid PUT action']);
        }
        break;
    case 'PATCH':
        switch ($action) {
            case 'toggleStatus':
                checkId($id);
                UserController::handleStatusToggle(intval($id));
                break;
            case 'aprove_reject_lawyer':
                checkId($id);
                LawyerController::approveLawyer(intval($id));
                break;
            case 'appointment_status':
                AppointmentController::updateStatus();
                break;
            default:
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Invalid PATCH action']);
        }
        break;
    case 'DELETE':
        switch ($action) {
            case 'deleteUser':
                checkId($id);
                UserController::deleteUser($id);
                break;
            case 'deleteAppointment':
                checkId($id);
                AppointmentController::deleteAppointment($id);
                break;
            case 'deleteCase':
                checkId($id);
                CaseController::deleteCase($id);
                break;
            case 'deleteDoc':
                checkId($id);
                DocumentController::deleteDocument($id);
                break;
            case 'cancelAppointment':
                AppointmentController::cancelAppointment();
                break;
            default:
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Invalid DELETE action']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed']);
        break;
}
