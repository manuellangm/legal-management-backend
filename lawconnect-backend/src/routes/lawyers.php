 <?php
 /*
require_once __DIR__ . '/../controllers/LawyerController.php';

$lawyerController = new LawyerController();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) $lawyerController->getLawyerById($_GET['id']);
        elseif (isset($_GET['specialty'])) $lawyerController->getLawyersBySpecialty($_GET['specialty']);
        else $lawyerController->getAllLawyers();
        break;
    case 'POST':
        $lawyerController->registerLawyer();
        break;
    case 'PUT':
        $lawyerController->updateLawyerStatus();
        break;
    case 'DELETE':
        if (isset($_GET['id'])) $lawyerController->deleteLawyer($_GET['id']);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
} */
