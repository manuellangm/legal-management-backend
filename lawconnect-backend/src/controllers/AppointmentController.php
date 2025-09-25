<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/mail.php';

class AppointmentController
{
    // 1. Create appointment (Client side)
    public static function createAppointment()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $clientId = $data['client_id'] ?? null;
        $lawyerId = $data['lawyer_id'] ?? null;
        $date = $data['date'] ?? null;
        $time = $data['time'] ?? null;

        if (!$clientId || !$lawyerId || !$date || !$time) {
            http_response_code(400);
            echo json_encode(['error' => 'All fields are required']);
            return;
        }

        $conn = getDbConnection();

        // Insert appointment
        $stmt = $conn->prepare("INSERT INTO appointments (client_id, lawyer_id, date, time, status) VALUES (?, ?, ?, ?, 'Pending')");
        $stmt->bind_param("iiss", $clientId, $lawyerId, $date, $time);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Appointment booked successfully']);

            // Notify lawyer via email
            $lawyerRes = $conn->query("SELECT name, email FROM users WHERE id=$lawyerId AND role='lawyer'");
            if ($lawyerRes->num_rows > 0) {
                $lawyer = $lawyerRes->fetch_assoc();
                $subject = "New Appointment Request";
                $body = "Hi {$lawyer['name']},<br><br>You have a new appointment request on $date at $time. Please review and confirm.";
                sendMail($lawyer['email'], $lawyer['name'], $subject, $body);
            }
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create appointment']);
        }
    }

    // 3. Admin: Get all appointments
    public static function getAllAppointments()
    {
        $conn = getDbConnection();
        $result = $conn->query("
            SELECT a.id, a.client_id, a.lawyer_id, a.appointment_date, a.appointment_time, a.status,
                   c.name AS client_name, l.name AS lawyer_name, m.specialty
            FROM appointments a
            JOIN users c ON a.client_id = c.id
            JOIN users l ON a.lawyer_id = l.id
            JOIN lawyers m ON l.id = m.user_id
            ORDER BY a.appointment_date DESC, a.appointment_time DESC
        ");

        $appointments = [];
        while ($row = $result->fetch_assoc()) {
            $appointments[] = $row;
        }

        if (count($appointments) === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Appointment not found']);
            exit;
        }

        echo json_encode(['status' => 'OK', 'appointments' => $appointments]);
    }

    // 4. Lawyer: Get own appointments
    public static function getLawyerAppointments($lawyerId)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("
            SELECT a.id, a.client_id, a.appointment_date as date, a.appointment_time as time, a.status, c.name AS client_name
            FROM appointments a
            JOIN users c ON a.client_id = c.id
            WHERE a.lawyer_id=?
            ORDER BY a.appointment_date DESC, a.appointment_time DESC
        ");
        $stmt->bind_param("i", $lawyerId);
        $stmt->execute();
        $result = $stmt->get_result();

        $appointments = [];
        while ($row = $result->fetch_assoc()) {
            $appointments[] = $row;
        }

        if (count($appointments) == 0) {
            echo json_encode(['data' => [], 'status' => 'error']);
            exit;
        }

        echo json_encode(['data' => $appointments, 'status' => 'OK']);
    }

    // 5. Update appointment status (Admin or Lawyer)
    public static function updateStatus()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? null;
        $status = $data['status'] ?? null; // e.g., Pending, Confirmed, Cancelled

        if (!$id || !$status) {
            http_response_code(400);
            echo json_encode(['message' => 'Invalid input', 'status' => 'error']);
            return;
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("UPDATE appointments SET status=? WHERE id=?");
        $stmt->bind_param("si", $status, $id);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Appointment status updated']);
        } else {
            http_response_code(500);
            echo json_encode(['message' => 'Failed to update status', 'status' => 'error']);
        }
    }

    // 6. Delete appointment (Admin)
    public static function deleteAppointment($id)
    {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'Appointment ID required']);
            return;
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("DELETE FROM appointments WHERE id=?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Appointment deleted']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete appointment']);
        }
    }

    // 7. Get appointments per month (Admin dashboard chart)
    public static function getAppointmentsPerMonth()
    {
        $conn = getDbConnection();
        $result = $conn->query("
            SELECT DATE_FORMAT(appointment_date, '%Y-%m') AS month, COUNT(*) AS total
            FROM appointments
            GROUP BY month
            ORDER BY month ASC
        ");

        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }

        if (count($data) === 0) {
            echo json_encode(['message' => 'Appointment not found']);
            exit;
        }

        echo json_encode(['status' => 'OK', 'data' => $data]);
    }

    // 8. Get lawyers by specialty (Admin stats)
    public static function getLawyersBySpecialty()
    {
        $conn = getDbConnection();
        $result = $conn->query("
            SELECT specialty as name, COUNT(*) AS value
            FROM lawyers
            GROUP BY specialty
        ");

        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }

        if (count($data) === 0) {
            echo json_encode(['message' => 'Lawyers not found']);
            exit;
        }

        echo json_encode(['status' => 'OK', 'data' => $data]);
    }

    // 9. Get client appointment
    public static function getClientAppointment($id)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("
            SELECT a.id, a.client_id, a.lawyer_id, a.appointment_date as date, a.appointment_time as time, a.status, l.name AS lawyer_name
            FROM appointments a
            JOIN users l ON a.lawyer_id = l.id
            WHERE a.client_id=?
            ORDER BY a.appointment_date DESC, a.appointment_time DESC
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        $appointments = [];
        while ($row = $result->fetch_assoc()) {
            $appointments[] = $row;
        }

        if (count($appointments) == 0) {
            echo json_encode(['data' => [], 'status' => 'error']);
            exit;
        }

        echo json_encode(['data' => $appointments, 'status' => 'OK']);
    }

    // 10. Get client's appointment by month
    public static function clientMonthlyAppointment($id)
    {
        $conn = getDbConnection();
        $result = $conn->query("
            SELECT DATE_FORMAT(appointment_date, '%Y-%m-%d') AS date, COUNT(*) AS appointments
            FROM appointments WHERE client_id = " . $id . "
            GROUP BY date
            ORDER BY date ASC
        ");

        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }

        if (count($data) === 0) {
            echo json_encode(['message' => 'Appointment not found', 'data' => []]);
            exit;
        }

        echo json_encode(['status' => 'OK', 'data' => $data]);
    }

    // 11. Delete appointment(@Param: appoinmentID, clientID, lawyerID)
    public static function cancelAppointment()
    {
        $id = $_GET['id'] ?? null;
        $clientId = $_GET['clientId'] ?? null;
        $lawyerId = $_GET['lawyerId'] ?? null;

        if (!$id || !$clientId || !$lawyerId) {
            echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
            exit;
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("DELETE FROM appointments WHERE id=? AND client_id=? AND lawyer_id=?");
        $stmt->bind_param("iii", $id, $clientId, $lawyerId);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Appointment deleted']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to delete appointment']);
        }
    }
}
