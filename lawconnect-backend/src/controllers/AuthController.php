<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/jwt.php';
require_once __DIR__ . '/../../config/mail.php';

class AuthController
{

    // User login
    public static function login()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        if (!$email || !$password) {
            http_response_code(400);
            echo json_encode(['message' => 'Email and password are required', 'status' => 'error']);
            return;
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(401);
            echo json_encode(['message' => 'Invalid credentials', 'status' => 'error']);
            return;
        }

        $user = $result->fetch_assoc();

        if (!password_verify($password, $user['password'])) {
            http_response_code(401);
            echo json_encode(['message' => 'Invalid credentials', 'status' => 'error']);
            return;
        }


        // Generate JWT token
        $token = generateJWT($user['id'], $user['email'], $user['role']);

        $sql = $conn->query("SELECT id FROM lawyers WHERE user_id = " . $user['id']);
        if ($sql->num_rows > 0) {
            $lawyer = $sql->fetch_assoc();
            echo json_encode([
                'status' => 'OK',
                'message' => 'Login successful',
                'token' => $token,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'lawyerId' => $lawyer['id']
                ]
            ]);
            exit;
        } else {
            echo json_encode([
                'status' => 'OK',
                'message' => 'Login successful',
                'token' => $token,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                ]
            ]);
        }
    }

    // User / Lawyer registration
    public static function register()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $name = $data['name'] ?? '';
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        $role = $data['role'] ?? 'client'; // default role is client

        if (!$name || !$email || !$password) {
            http_response_code(400);
            echo json_encode(['message' => 'Name, email and password are required', 'status' => 'error']);
            return;
        }

        $conn = getDbConnection();

        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            http_response_code(400);
            echo json_encode(['message' => 'Email already registered', 'status' => 'error']);
            return;
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // If role is lawyer, require approval and verification token
        if ($role === 'lawyer') {
            $verificationToken = bin2hex(random_bytes(32));
            $approved = 0; // admin must approve
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, is_approved, verification_token) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiss", $name, $email, $hashedPassword, $role, $approved, $verificationToken);
            $stmt->execute();

            // Send verification email
            $verifyLink = $_ENV['FRONTEND_URL'] . "/verify-lawyer?token=$verificationToken";
            $subject = "Verify Your Lawyer Account";
            $body = "Hi $name,<br><br>Thank you for registering as a lawyer. Click the link below to verify your account:<br><a href='$verifyLink'>$verifyLink</a><br><br>After admin approval, you will be able to login.";

            sendMail($email, $name, $subject, $body);

            echo json_encode(['status' => 'OK', 'message' => 'Registration successful. Please verify your email. Admin will approve your account.']);
            return;
        }

        // Client registration - auto-approved
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, is_approved) VALUES (?, ?, ?, ?, ?)");
        $approved = 1;
        $stmt->bind_param("ssssi", $name, $email, $hashedPassword, $role, $approved);
        $stmt->execute();

        // Generate JWT token
        $userId = $stmt->insert_id;
        $token = generateJWT($userId, $email, $role);

        echo json_encode([
            'status' => 'success',
            'message' => 'Account created successsfully',
            'token' => $token,
            'user' => [
                'id' => $userId,
                'name' => $name,
                'email' => $email,
                'role' => $role
            ]
        ]);
    }


    // Send verification code for password reset
    public static function forgotPassword()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $email = $data['email'] ?? '';

        if (!$email) {
            http_response_code(400);
            echo json_encode(['error' => 'Email is required']);
            return;
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT id, name FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Email not found']);
            return;
        }

        $user = $result->fetch_assoc();
        $code = rand(100000, 999999); // 6-digit verification code
        $expiry = date("Y-m-d H:i:s", strtotime('+10 minutes'));

        $stmt = $conn->prepare("UPDATE users SET reset_token=?, reset_token_expiry=? WHERE id=?");
        $stmt->bind_param("ssi", $code, $expiry, $user['id']);
        $stmt->execute();

        $subject = "Password Reset Verification Code";
        $body = "Hi {$user['name']},<br><br>Your verification code is: <b>$code</b><br>This code expires in 10 minutes.";

        sendMail($email, $user['name'], $subject, $body);

        echo json_encode(['status' => 'success', 'message' => 'Verification code sent']);
    }

    // Reset password using verification code
    public static function resetPasswordWithCode()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $email = $data['email'] ?? '';
        $code = $data['code'] ?? '';
        $newPassword = $data['password'] ?? '';

        if (!$email || !$code || !$newPassword) {
            http_response_code(400);
            echo json_encode(['error' => 'Email, code, and new password are required']);
            return;
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT id, reset_token, reset_token_expiry FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Email not found']);
            return;
        }

        $user = $result->fetch_assoc();

        if ($user['reset_token'] !== $code || strtotime($user['reset_token_expiry']) < time()) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid or expired verification code']);
            return;
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=?, reset_token=NULL, reset_token_expiry=NULL WHERE id=?");
        $stmt->bind_param("si", $hashedPassword, $user['id']);
        $stmt->execute();

        echo json_encode(['status' => 'success', 'message' => 'Password reset successful']);
    }


    // Reset password via email
    public static function resetPassword()
    {
        $data = json_decode(file_get_contents('php://input'), true);
        $email = $data['email'] ?? '';

        if (!$email) {
            http_response_code(400);
            echo json_encode(['error' => 'Email is required']);
            return;
        }

        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT id, name FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Email not found']);
            return;
        }

        $user = $result->fetch_assoc();
        $token = bin2hex(random_bytes(32));

        // Save token and expiry in database
        $expiry = date("Y-m-d H:i:s", strtotime('+1 hour'));
        $stmt = $conn->prepare("UPDATE users SET reset_token=?, reset_token_expiry=? WHERE id=?");
        $stmt->bind_param("ssi", $token, $expiry, $user['id']);
        $stmt->execute();

        // Send reset email
        $resetLink = $_ENV['FRONTEND_URL'] . "/reset-password?token=$token";
        $subject = "Password Reset Request";
        $body = "Hi {$user['name']},<br><br>Click this link to reset your password: <a href='$resetLink'>$resetLink</a><br><br>This link expires in 1 hour.";

        sendMail($email, $user['name'], $subject, $body);

        echo json_encode(['status' => 'success', 'message' => 'Password reset email sent']);
    }
}
