<?php
require_once __DIR__ . '/../controllers/AppointmentController.php';

$appointmentController = new AppointmentController();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['month'])) $appointmentController->getAppointmentsPerMonth($_GET['month']);
        elseif (isset($_GET['lawyer_id'])) $appointmentController->getLawyerAppointments($_GET['lawyer_id']);
        else $appointmentController->getAllAppointments();
        break;
    case 'POST':
        $appointmentController->createAppointment();
        break;
    case 'PUT':
        // $appointmentController->updateAppointment();
        break;
    case 'DELETE':
        if (isset($_GET['id'])) $appointmentController->deleteAppointment($_GET['id']);
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}
