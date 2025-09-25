<?php
require_once __DIR__ . '/../config/database.php';

class Appointment
{
    public $id;
    public $client_id;
    public $lawyer_id;
    public $date;
    public $time;
    public $status; // pending, confirmed, completed, cancelled
    public $created_at;

    public static function tableName()
    {
        return 'appointments';
    }

    public static function findByMonth($month)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT * FROM appointments WHERE MONTH(date)=?");
        $stmt->bind_param("i", $month);
        $stmt->execute();
        return $stmt->get_result();
    }
}


