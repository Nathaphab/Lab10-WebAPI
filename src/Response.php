<?php
// src/Response.php (ปรับปรุงแล้ว)

class Response {
    
    // ตั้งค่า CORS (จำเป็นสำหรับ Web API)
    public static function setCorsHeaders() {
        header("Access-Control-Allow-Origin: *");
        header("Content-Type: application/json; charset=UTF-8"); // กำหนด Content-Type เป็น JSON
        header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
        header("Access-Control-Max-Age: 3600");
        header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
    }

    public static function json($data, $statusCode = 200) {
        self::setCorsHeaders();
        http_response_code($statusCode);
        
        // **********************************************
        // เพิ่ม JSON_PRETTY_PRINT เพื่อจัดรูปแบบ JSON ให้สวยงาม
        // **********************************************
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    // Response สำหรับ 200 OK (สำเร็จ)
    public static function ok($data) {
        self::json(["data" => $data], 200);
    }
    
    // Response สำหรับ 201 Created (สร้างใหม่)
    public static function created($message, $data = []) {
        self::json(["message" => $message, "data" => $data], 201);
    }

    // Response สำหรับ 404 Not Found (ไม่พบ)
    public static function notFound($message = "Not found") {
        self::json(["error" => $message], 404);
    }
    
    // Response สำหรับ 400 Bad Request (ข้อมูลไม่ถูกต้อง)
    public static function badRequest($message = "Bad Request", $details = []) {
        self::json(["error" => $message, "details" => $details], 400);
    }

    // Response สำหรับ 409 Conflict (ข้อมูลซ้ำ เช่น SKU)
    public static function conflict($message = "Conflict") {
        self::json(["error" => $message], 409);
    }

    // Response สำหรับ OPTIONS request (CORS Preflight)
    public static function preflight() {
        self::setCorsHeaders();
        http_response_code(200);
        exit();
    }
}
?>