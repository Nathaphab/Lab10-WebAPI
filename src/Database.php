<?php
// src/Database.php

class Database {
    private $host = "localhost";
    private $db_name = "webapi_demo"; // ต้องสร้างตาม SQL ที่กำหนด
    private $username = "root";       // เปลี่ยนตามการตั้งค่า XAMPP ของคุณ
    private $password = "";           // เปลี่ยนตามการตั้งค่า XAMPP ของคุณ
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", 
                                    $this->username, 
                                    $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        } catch(PDOException $exception) {
            // ใน API ควรจัดการ Error อย่างเหมาะสม ไม่ใช่แค่ die
            http_response_code(500); 
            echo json_encode(["error" => "Database connection error: " . $exception->getMessage()]);
            die();
        }
        return $this->conn;
    }
}

?>