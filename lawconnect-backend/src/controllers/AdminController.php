<?php
require_once __DIR__ . '/../../config/database.php';

class AdminController
{

    // Get all users
    public function getUsers()
    {
        $conn = getDbConnection();
        $result = $conn->query("SELECT id, name, email, role, approved, specialty FROM users");

        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }

        echo json_encode($users);
    }

    // Get all lawyers pending approval
    public function getPendingLawyers()
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT id, name, email, specialty FROM users WHERE role='lawyer' AND approved=0");
        $stmt->execute();
        $result = $stmt->get_result();

        $lawyers = [];
        while ($row = $result->fetch_assoc()) {
            $lawyers[] = $row;
        }

        echo json_encode($lawyers);
    }

    // Delete a user by ID
    public function deleteUser($id)
    {
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'User ID is required']);
            return;
        }

        $conn = getDbConnection();

        // Check if user exists
        $stmt = $conn->prepare("SELECT id, name, email, role FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            return;
        }

        $user = $result->fetch_assoc();

        // Delete the user
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            echo json_encode([
                'status' => 'success',
                'message' => "User '{$user['name']}' ({$user['role']}) deleted successfully"
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete user']);
        }
    }

    // Get appointments count grouped by month
    public function getAppointmentsPerMonth()
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("
        SELECT 
            DATE_FORMAT(date, '%Y-%m') AS month, 
            COUNT(*) AS total
        FROM appointments
        GROUP BY month
        ORDER BY month ASC
    ");
        $stmt->execute();
        $result = $stmt->get_result();

        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }

        echo json_encode(['status' => 'success', 'data' => $data]);
    }

    // Get list of lawyers grouped by specialty
    public function getLawyersBySpecialty()
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("
        SELECT specialty, id, name, email 
        FROM users 
        WHERE role='lawyer' 
        ORDER BY specialty, name
    ");
        $stmt->execute();
        $result = $stmt->get_result();

        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[$row['specialty']][] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'email' => $row['email']
            ];
        }

        echo json_encode(['status' => 'success', 'data' => $data]);
    }

    // Update admin profile including optional profile picture
    public function updateProfile()
    {
        // For JSON data
        $data = json_decode(file_get_contents('php://input'), true);

        $id = $data['id'] ?? null;
        $name = $data['name'] ?? null;
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null; // optional

        if (!$id || !$name || !$email) {
            http_response_code(400);
            echo json_encode(['error' => 'ID, name, and email are required']);
            return;
        }

        $conn = getDbConnection();

        $fields = "name=?, email=?";
        $params = [$name, $email];
        $types = "ss";

        // Optional password
        if ($password) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $fields .= ", password=?";
            $params[] = $hashedPassword;
            $types .= "s";
        }

        // Optional profile picture upload
        if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
            $uploadDir = __DIR__ . '/../uploads/profile_pics/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $fileName = uniqid() . '_' . basename($_FILES['profile_picture']['name']);
            $targetFile = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $targetFile)) {
                $fields .= ", profile_pic=?";
                $params[] = $fileName;
                $types .= "s";
            }
        }

        $fields .= " WHERE id=? AND role='admin'";
        $params[] = $id;
        $types .= "i";

        $stmt = $conn->prepare("UPDATE users SET $fields");
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Profile updated successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update profile']);
        }
    }
}
