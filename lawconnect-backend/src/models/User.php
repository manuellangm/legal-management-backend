<?php
require_once __DIR__ . '/../config/database.php';

class User
{
    public $id;
    public $name;
    public $email;
    public $password;
    public $phone;
    public $role;
    public $profile_pic;
    public $created_at;

    public static function tableName() {
        return 'users';
    }

    // Find by email
    public static function findByEmail($email) {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Find by ID
    public static function findById($id) {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}
