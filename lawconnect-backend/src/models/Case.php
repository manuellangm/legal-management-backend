<?php
require_once __DIR__ . '/../config/database.php';

class CaseModel
{
    public $id;
    public $client_id;
    public $lawyer_id;
    public $title;
    public $status; // active, closed
    public $last_update;
    public $created_at;

    public static function tableName()
    {
        return 'cases';
    }

    public static function findById($id)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT * FROM cases WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public static function findAll()
    {
        $conn = getDbConnection();
        $result = $conn->query("SELECT * FROM cases ORDER BY last_update DESC");
        return $result;
    }
}
