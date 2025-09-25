<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/mail.php';

class DocumentController
{
    // 1. Get all documents (admin or lawyer sees their docs)
    public static function getDocuments($userId = null)
    {
        $conn = getDbConnection();
        $role = json_encode(file_get_contents("php://input"), true);

        if ($role === 'lawyer') {
            $stmt = $conn->prepare("
                SELECT d.id, d.name, d.type, d.client_id, d.lawyer_id, d.case_id, d.uploaded_at, d.content as content,
                       c.name AS client_name, cs.title AS case_title
                FROM documents d
                LEFT JOIN users c ON d.client_id = c.id
                LEFT JOIN cases cs ON d.case_id = cs.id
                WHERE d.lawyer_id = ?
                ORDER BY d.uploaded_at DESC
            ");
            $stmt->bind_param("i", $userId);
        } else {
            $stmt = $conn->prepare("
                SELECT d.id, d.name, d.type, d.client_id, d.lawyer_id, d.case_id, d.uploaded_at,
                       c.name AS client_name, cs.title AS case_title
                FROM documents d
                LEFT JOIN users c ON d.client_id = c.id
                LEFT JOIN cases cs ON d.case_id = cs.id
                ORDER BY d.uploaded_at DESC
            ");
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $docs = [];
        while ($row = $result->fetch_assoc()) {
            $docs[] = $row;
        }

        if (count($docs) === 0) {
            echo json_encode(['status' => '404', 'data' => []]);
            exit;
        }

        echo json_encode(['status' => 'OK', 'data' => $docs]);
    }

    // 2. Upload a document
    public static function uploadDocument()
    {
        if (!isset($_FILES['document'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'No file uploaded']);
            return;
        }

        $file = $_FILES['document'];
        $clientId = $_POST['client_id'] ?? null;
        $lawyerId = $_POST['lawyer_id'] ?? null;
        $caseId = $_POST['case_id'] ?? null;
        $content = $_POST['content'] ?? null;

        if (!$clientId || !$lawyerId || !$caseId || !$content) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Client, lawyer, case IDs and content are required']);
            return;
        }

        $targetDir = __DIR__ . '/uploads/documents/';
        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

        $filename = time() . "_" . basename($file['name']);
        $targetFile = $targetDir . $filename;
        $file_path = 'http://localhost/legal-case-management/lawconnect-backend/uploads/documents/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            $conn = getDbConnection();
            $stmt = $conn->prepare("
                INSERT INTO documents (name, type, client_id, lawyer_id, case_id, file_path,content, uploaded_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $type = pathinfo($filename, PATHINFO_EXTENSION);
            $stmt->bind_param("ssiiiss", $filename, $type, $clientId, $lawyerId, $caseId, $file_path, $content);

            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Document uploaded successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => 'Failed to save document in database']);
            }
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to move uploaded file']);
        }
    }

    // 3. Download a document
    public static function downloadDocument($docId)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT name FROM documents WHERE id = ?");
        $stmt->bind_param("i", $docId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Document not found']);
            return;
        }

        $doc = $result->fetch_assoc();
        $filePath = __DIR__ . '/../uploads/documents/' . $doc['name'];

        if (!file_exists($filePath)) {
            http_response_code(404);
            echo json_encode(['error' => 'File does not exist']);
            return;
        }

        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($doc['name']) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public static');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }

    // 4. Delete a document
    public static function deleteDocument($docId)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT name FROM documents WHERE id = ?");
        $stmt->bind_param("i", $docId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'error' => 'Document not found']);
            return;
        }

        $doc = $result->fetch_assoc();
        $filePath = __DIR__ . '/../uploads/documents/' . $doc['name'];

        if (file_exists($filePath)) unlink($filePath);

        $stmt = $conn->prepare("DELETE FROM documents WHERE id = ?");
        $stmt->bind_param("i", $docId);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Document deleted successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'error' => 'Failed to delete document from database']);
        }
    }
}
