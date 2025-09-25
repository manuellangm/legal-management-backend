<?php
require_once __DIR__ . '/../config/database.php';

class Document
{
    public $id;
    public $client_id;
    public $lawyer_id;
    public $case_id;
    public $name;
    public $type;
    public $content; // or path to file
    public $upload_date;

    public static function tableName()
    {
        return 'documents';
    }

    public static function findByCaseId($caseId)
    {
        $conn = getDbConnection();
        $stmt = $conn->prepare("SELECT * FROM documents WHERE case_id=? ORDER BY upload_date DESC");
        $stmt->bind_param("i", $caseId);
        $stmt->execute();
        return $stmt->get_result();
    }
}
