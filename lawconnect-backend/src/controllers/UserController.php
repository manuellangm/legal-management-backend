<?php
require_once __DIR__ . '/../../config/database.php';

class UserController
{
    // 1. Get all users (for admin panel)
    public static function getAllUsers()
    {
        $conn = getDbConnection();
        $result = $conn->query("SELECT id, name, email, role, created_at, profile_picture, status FROM users WHERE role='client' ORDER BY created_at DESC");

        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }

        if (count($users) === 0) {
            echo json_encode(['message' => 'No users found']);
            return;
        }

        echo json_encode(['status' => 'OK', 'users' => $users]);
        exit;
    }

    // 2. Get single user by ID
    public static function getUser($id)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT id, name, email, role, profile_picture FROM users WHERE id=? AND role='client'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
            return;
        }

        echo json_encode($result->fetch_assoc());
        exit;
    }

    // 3. Register a new client
    public static function register()
    {
        $data = $_POST;
        $name = $data['name'] ?? '';
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        $phone = $data['phone'] ?? '';

        if (!$name || !$email || !$password) {
            http_response_code(400);
            echo json_encode(['error' => 'Name, email, and password are required']);
            return;
        }

        $conn = getDbConnection();

        // Check email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            http_response_code(409);
            echo json_encode(['error' => 'Email already registered']);
            return;
        }

        // Handle profile picture if uploaded
        $profilePic = null;
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/users/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $profilePic = time() . "_" . basename($_FILES['profile_pic']['name']);
            move_uploaded_file($_FILES['profile_pic']['tmp_name'], $uploadDir . $profilePic);
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, role, profile_pic, created_at) VALUES (?, ?, ?, ?, 'client', ?, NOW())");
        $stmt->bind_param("sssss", $name, $email, $hashedPassword, $phone, $profilePic);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Client registered successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to register client']);
        }
    }

    // 4. Update client profile
    public static function updateProfile($id)
    {
        $conn = getDbConnection();
        $data = $_POST;
        $name = $data['name'] ?? null;
        $email = $data['email'] ?? null;

        // Handle profile picture
        $profilePic = null;
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/users/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $profilePic = time() . "_" . basename($_FILES['profile_pic']['name']);
            move_uploaded_file($_FILES['profile_pic']['tmp_name'], $uploadDir . $profilePic);
        }

        $fields = [];
        $types = '';
        $values = [];

        if ($name) {
            $fields[] = "name=?";
            $types .= "s";
            $values[] = $name;
        }
        if ($email) {
            $fields[] = "email=?";
            $types .= "s";
            $values[] = $email;
        }
        if ($profilePic) {
            $fields[] = "profile_picture=?";
            $types .= "s";
            $values[] = $profilePic;
        }

        if (empty($fields)) {
            echo json_encode(['status' => 'success', 'message' => 'No changes']);
            return;
        }

        $types .= "i";
        $values[] = $id;

        $sql = "UPDATE users SET " . implode(", ", $fields) . " WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$values);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Profile updated']);
        } else {
            http_response_code(500);
            echo json_encode(['message' => 'Failed to update profile']);
        }
    }

    // 5. Delete client or lawyer (admin)
    public static function deleteUser($id)
    {
        $data = $_GET;
        $role = $data['role'] ?? 'client';
        $conn = getDbConnection();
        $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role='client'");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'User deleted']);
        } else {
            http_response_code(500);
            echo json_encode(['message' => 'Failed to delete user', 'status' => 'error']);
        }
    }

    // 6. Activate/Deactivate account (admin)
    public static function handleStatusToggle($id)
    {
        $data = json_decode(file_get_contents('php://input'), true);

        $status = $data['status'];

        if ($status) {
            $conn = getDbConnection();
            $stmt = $conn->prepare("UPDATE users SET status = '$status' WHERE id = ?");
            $stmt->bind_param('i', $id);

            if ($stmt->execute()) {
                if ($status === 'Active') {
                    echo json_encode(['status' => 'success', 'message' => 'Account activated']);
                    exit;
                } else if($status='Inactive') {
                    echo json_encode(['status' => 'success', 'message' => 'Account deativated']);
                    exit;
                } else {
                    echo json_encode(['message' => 'Unknown status']);
                    exit;
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to update account']);
                exit;
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Status is required']);
        }
    }
}
