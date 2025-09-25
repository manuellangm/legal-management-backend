<?php
require_once __DIR__ . '/../config/database.php';

class Lawyer
{
    public $id;
    public $name;
    public $email;
    public $password;
    public $specialty;
    public $phone;
    public $profile_pic;
    public $status; // pending, approved
    public $created_at;

    public static function tableName() {
        return 'lawyers';
    }

    public static function findById($id) {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT * FROM lawyers WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public static function findBySpecialty($specialty) {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT * FROM lawyers WHERE specialty=? AND status='approved'");
        $stmt->bind_param("s", $specialty);
        $stmt->execute();
        return $stmt->get_result();
    }
}
