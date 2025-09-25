<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/mail.php';

class CaseController
{
    // 1. Create a new case (admin or lawyer)
    public static function createCase()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $title = $data['title'] ?? null;
        $lawyerId = $data['lawyer_id'] ?? null;
        $clientId = $data['client_id'] ?? null;
        $description = $data['description'] ?? null;
        $status = $data['status'] ?? 'Active';

        if (!$title || !$lawyerId || !$clientId) {
            http_response_code(400);
            echo json_encode(['message' => 'Title, lawyer_id, description, and client_id are required', 'status' => 'error']);
            return;
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("INSERT INTO cases (title, lawyer_id, client_id, description, status, last_update) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("siiss", $title, $lawyerId, $clientId, $description, $status);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Case created successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to create case']);
        }
    }

    // 2. Get all cases (admin)
    public static function getAllCases()
    {
        $conn = getDbConnection();
        $result = $conn->query("
            SELECT c.id, c.title, c.status, c.last_update,
                   l.name AS lawyer_name, cl.name AS client_name
            FROM cases c
            JOIN users l ON c.lawyer_id = l.id
            JOIN users cl ON c.client_id = cl.id
            ORDER BY c.last_update DESC
        ");

        $cases = [];
        while ($row = $result->fetch_assoc()) {
            $cases[] = $row;
        }

        if (count($cases) === 0) {
            echo json_encode(['status' => 'error', 'data' => []]);
        }

        echo json_encode(['status' => 'success', 'data' => $cases]);
    }

    // 3. Get cases by lawyer (for lawyer dashboard)
    public static function getLawyerCases($lawyerId)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("
            SELECT c.id, c.title, c.status, c.client_id, c.last_update, c.description,
                   cl.name AS client_name
            FROM cases c
            JOIN users cl ON c.client_id = cl.id
            WHERE c.lawyer_id=?
            ORDER BY c.last_update DESC
        ");
        $stmt->bind_param("i", $lawyerId);
        $stmt->execute();
        $result = $stmt->get_result();

        $cases = [];
        while ($row = $result->fetch_assoc()) {
            $cases[] = $row;
        }

        if (count($cases) === 0) {
            echo json_encode(['status' => 'error', 'data' => []]);
        }

        echo json_encode(['status' => 'success', 'data' => $cases]);
    }

    // 4. Get a single case details including associated clients (for modal view)
    public static function getCaseDetails($caseId)
    {
        $conn = getDbConnection();

        // Get case info
        $stmt = $conn->prepare("
            SELECT c.id, c.title, c.status, c.last_update,
                   l.name AS lawyer_name, cl.name AS client_name, cl.email AS client_email
            FROM cases c
            JOIN users l ON c.lawyer_id = l.id
            JOIN users cl ON c.client_id = cl.id
            WHERE c.id=?
        ");
        $stmt->bind_param("i", $caseId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Case not found']);
            return;
        }

        $case = $result->fetch_assoc();
        echo json_encode($case);
    }

    // 5. Update case (title/status)
    public static function updateCase()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $caseId = $data['id'] ?? null;
        $title = $data['title'] ?? null;
        $status = $data['status'] ?? null;
        $description = $data['description'] ?? null;

        if (!$caseId || (!$title && !$status && !$description)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
            return;
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("UPDATE cases SET title=COALESCE(?, title), status=COALESCE(?, status), description=COALESCE(?, description), last_update=NOW() WHERE id=?");
        $stmt->bind_param("sssi", $title, $status, $description, $caseId);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Case updated']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to update case']);
        }
    }

    // 6. Delete a case (admin)
    public static function deleteCase($caseId)
    {
        if (!$caseId) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Case ID required']);
            return;
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("DELETE FROM cases WHERE id=?");
        $stmt->bind_param("i", $caseId);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Case deleted']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'status' => 'Failed to delete case']);
        }
    }

    // 7. Get all client case by client ID
    public static function getClientCases($id)
    {
       
        $conn = getDbConnection();
        $stmt = $conn->prepare("
            SELECT c.id, c.title, c.status, c.client_id, c.lawyer_id, c.last_update, c.description,
                   client_u.name AS client_name, lawyer_u.name AS lawyer_name
            FROM cases c
            JOIN users client_u ON c.client_id = client_u.id
            JOIN lawyers l ON l.id = c.lawyer_id
            JOIN users lawyer_u ON lawyer_u.id = l.user_id
            WHERE c.client_id=?
            ORDER BY c.last_update DESC
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        $cases = [];
        while ($row = $result->fetch_assoc()) {
            $cases[] = $row;
        }

        if (count($cases) === 0) {
            echo json_encode(['status' => 'error', 'data' => []]);
            exit;
        }

        echo json_encode(['status' => 'success', 'data' => $cases]);
    }
}
