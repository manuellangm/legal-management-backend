<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/mail.php';

class LawyerController
{
    // 1. Get all lawyers (for admin panel)
    public static function getAllLawyersWithAvailability()
    {
        $conn = getDbConnection();

        // Only include lawyers with availability
        $sql = "
        SELECT 
            u.id AS user_id, 
            u.name, 
            u.email, 
            u.created_at, 
            u.profile_picture AS profile, 
            u.status, 
            l.id AS lawyer_id, 
            l.specialty, 
            l.approved, 
            l.experience_years, 
            av.day, 
            av.time_slot
        FROM users u
        JOIN lawyers l ON u.id = l.user_id
        JOIN lawyer_availability av ON av.lawyer_id = l.id
        WHERE u.role='lawyer'
        ORDER BY u.created_at DESC
    ";

        $result = $conn->query($sql);

        $lawyers = [];

        while ($row = $result->fetch_assoc()) {
            $userId = $row['user_id'];

            if (!isset($lawyers[$userId])) {
                // Initialize the lawyer record
                $lawyers[$userId] = [
                    'user_id' => $row['user_id'],
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'created_at' => $row['created_at'],
                    'profile' => $row['profile'],
                    'status' => $row['status'],
                    'lawyer_id' => $row['lawyer_id'],
                    'specialty' => $row['specialty'],
                    'approved' => $row['approved'],
                    'experience_years' => $row['experience_years'],
                    'availability' => [], // nested array for slots
                ];
            }

            // Add the availability if it exists
            if ($row['day'] && $row['time_slot']) {
                $lawyers[$userId]['availability'][$row['day']][] = $row['time_slot'];
            }
        }

        // Reset numeric keys for JSON
        $lawyers = array_values($lawyers);

        if (count($lawyers) === 0) {
            echo json_encode(['status' => 'error', 'data' => [], 'message' => 'No lawyers found']);
            exit;
        }

        echo json_encode(['status' => 'OK', 'data' => $lawyers]);
    }



    // 2. Get a single lawyer by ID
    public function getLawyer($id)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT id, name, email, specialty, approved, profile_pic FROM users WHERE id=? AND role='lawyer'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Lawyer not found']);
            return;
        }

        echo json_encode($result->fetch_assoc());
    }

    // 3. Register a new lawyer (from frontend form)
    public static function registerLawyer()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $name = $data['name'] ?? '';
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        $specialty = $data['specialty'] ?? '';
        $experienceYears = $data['experience_years'] ?? 0;

        if (!$name || !$email || !$password || !$specialty) {
            http_response_code(400);
            echo json_encode(['message' => 'Name, email, password, and specialty are required', 'status' => 'error']);
            return;
        }

        $conn = getDbConnection();

        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            http_response_code(409);
            echo json_encode(['message' => 'Email already registered', 'status' => 'error']);
            return;
        }

        // Handle profile picture if uploaded
        $profilePic = null;
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/lawyers/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $profilePic = time() . "_" . basename($_FILES['profile_pic']['name']);
            move_uploaded_file($_FILES['profile_pic']['tmp_name'], $uploadDir . $profilePic);
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert into users table
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, is_approved, profile_picture, created_at, updated_at) 
                            VALUES (?, ?, ?, 'lawyer', '0', ?, NOW(), NOW())");
        $stmt->bind_param("ssss", $name, $email, $hashedPassword, $profilePic);

        if ($stmt->execute()) {
            $userId = $stmt->insert_id;

            // Insert into lawyers table
            $stmt2 = $conn->prepare("INSERT INTO lawyers (user_id, specialty, experience_years, approved, created_at, updated_at) 
                                 VALUES (?, ?, ?, 0, NOW(), NOW())");
            $stmt2->bind_param("isi", $userId, $specialty, $experienceYears);

            if ($stmt2->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Lawyer registered successfully. Waiting for admin approval']);
            } else {
                http_response_code(500);
                echo json_encode(['message' => 'Failed to save lawyer details', 'status' => 'error']);
            }
        } else {
            http_response_code(500);
            echo json_encode(['message' => 'Failed to register lawyer', 'status' => 'error']);
        }
    }


    // 4. Approve or reject lawyer (admin)
    public static function approveLawyer($id)
    {
        $approve = json_decode(file_get_contents('php://input'), true)['approve'] ?? true;
        // echo json_encode($approve);
        // exit;

        $conn = getDbConnection();
        $stmt = $conn->prepare("UPDATE users SET is_approved=? WHERE id=? AND role='lawyer'");
        $approved = $approve ? 1 : 0;
        $stmt->bind_param("si", $approved, $id);

        if ($stmt->execute()) {
            $_stmt = $conn->prepare('UPDATE lawyers SET approved = ? WHERE user_id = ?');
            $_stmt->bind_param('si', $approved, $id);
            $_stmt->execute();

            // Optionally, send notification email
            $stmt2 = $conn->prepare("SELECT name, email FROM users WHERE id=?");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();
            $user = $stmt2->get_result()->fetch_assoc();

            $subject = $approve ? "Account Approved" : "Account Rejected";
            $body = $approve
                ? "Hi {$user['name']},<br>Your lawyer account has been approved. You can now log in."
                : "Hi {$user['name']},<br>Your lawyer account has been rejected. Please contact support.";

            // sendMail($user['email'], $user['name'], $subject, $body);

            echo json_encode(['status' => 'success', 'message' => $approve ? 'Lawyer approved' : 'Lawyer rejected']);
        } else {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => 'Failed to update approval status']);
        }
    }

    // 5. Update lawyer profile (handles file upload if present)
    public function updateProfile($id)
    {
        $conn = getDbConnection();
        $data = $_POST;
        $name = $data['name'] ?? null;
        $specialty = $data['specialty'] ?? null;
        $phone = $data['phone'] ?? null;

        // Handle profile picture
        $profilePic = null;
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/lawyers/';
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
        if ($specialty) {
            $fields[] = "specialty=?";
            $types .= "s";
            $values[] = $specialty;
        }
        if ($phone) {
            $fields[] = "phone=?";
            $types .= "s";
            $values[] = $phone;
        }
        if ($profilePic) {
            $fields[] = "profile_pic=?";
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
            echo json_encode(['error' => 'Failed to update profile']);
        }
    }

    // 6. Delete lawyer (admin)
    public function deleteLawyer($id)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role='lawyer'");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Lawyer deleted']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete lawyer']);
        }
    }

    // 7. Get lawyers by specialty (for landing page search)
    public function getLawyersBySpecialty($specialty)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT id, name, specialty, profile_pic FROM users WHERE role='lawyer' AND approved=1 AND specialty=?");
        $stmt->bind_param("s", $specialty);
        $stmt->execute();
        $result = $stmt->get_result();

        $lawyers = [];
        while ($row = $result->fetch_assoc()) {
            $lawyers[] = $row;
        }

        echo json_encode($lawyers);
    }

    // 8. Lawyer sets availability 
    public static function setAvailability()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $lawyerId = $data['lawyer_id'] ?? null;
        $availabilities = $data['availability'] ?? [];

        if (!$lawyerId || !$availabilities) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
            return;
        }

        $conn = getDbConnection();
        $success = false;
        $errors = [];

        foreach ($availabilities as $day => $availability) {
            foreach ($availability as $av) {
                if (!empty($av)) {
                    try {
                        $stmt  = $conn->prepare("
                            INSERT INTO lawyer_availability (lawyer_id, day, time_slot, created_at, updated_at)
                            VALUES (?, ?, ?, NOW(), NOW())
                        ");

                        if (!$stmt) {
                            throw new Exception("Prepare failed: " . $conn->error);
                        }

                        $stmt->bind_param('iss', $lawyerId, $day, $av);

                        if ($stmt->execute()) {
                            $success = true;
                        } else {
                            // Collect DB error (duplicate, constraint violation, etc.)
                            $errors[] = $stmt->error;
                        }

                        $stmt->close();
                    } catch (Exception $e) {
                        $errors[] = $e->getMessage();
                    }
                }
            }
        }

        if ($success) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Availability saved successfully',
                'errors' => $errors,
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Failed to save availability',
                'errors' => $errors,
            ]);
        }
    }

    // 9. Get lawyer availability
    public static function getAvailability($lawyerId)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT day, time_slot FROM lawyer_availability WHERE lawyer_id=?");
        $stmt->bind_param("i", $lawyerId);
        $stmt->execute();
        $result = $stmt->get_result();

        $availability = [];
        while ($row = $result->fetch_assoc()) {
            $availability[$row['day']][] = $row['time_slot'];
        }

        if (empty($availability)) {
            echo json_encode(['status' => 'error', 'data' => [], 'message' => 'No availability found']);
            return;
        }
        echo json_encode(['status' => 'OK', 'data' => $availability]);
    }

    // 10. Delete specific availability slot
    public static function deleteAvailability()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $lawyerId = $data['lawyer_id'] ?? null;
        $day = $data['day'] ?? null;
        $timeSlot = $data['time_slot'] ?? null;

        if (!$lawyerId || !$day || !$timeSlot) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
            return;
        }

        $conn = getDbConnection();
        try {
            $stmt = $conn->prepare("DELETE FROM lawyer_availability WHERE lawyer_id = ? AND day = ? AND time_slot = ?");
            $stmt->bind_param("iss", $lawyerId, $day, $timeSlot);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                echo json_encode(['status' => 'success', 'message' => 'Availability deleted successfully']);
            } else {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'Record not found']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
