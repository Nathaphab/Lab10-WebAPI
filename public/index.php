<?php
// public/index.php (หรือ public/api/index.php)

// 1. กำหนดการโหลดไฟล์ (Auto-loading หรือ require_once ธรรมดา)
require_once '../src/Database.php';
require_once '../src/Response.php';
require_once '../src/ApplianceController.php';

// 2. จัดการ CORS Preflight (OPTIONS request)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    Response::preflight();
}

// 3. เตรียมการเชื่อมต่อฐานข้อมูล
$database = new Database();
$db = $database->getConnection();
$controller = new ApplianceController($database);

// 4. การจัดการ Routing
// URI จะเป็น /api/appliances หรือ /api/appliances/3
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// กำหนด root path ของ API (ต้องตรงกับ RewriteBase ใน .htaccess) [cite: 55]
$root_path = '/appliances_api/public/api/'; 
$uri = str_replace($root_path, '', $uri);

$uri_parts = explode('/', trim($uri, '/'));

$resource = $uri_parts[0] ?? null; // appliances
$id = $uri_parts[1] ?? null;       // 3 (ถ้ามี)
$method = $_SERVER['REQUEST_METHOD'];

// การเรียก Controller ตาม Method และ URI
if ($resource === 'appliances') {
    if ($id === null) {
        // /api/appliances
        if ($method === 'GET') {
            $controller->index(); // Read All/Search [cite: 60]
        } elseif ($method === 'POST') {
            $controller->create(); // Create [cite: 84]
        } else {
            Response::badRequest("Method not supported for this resource.");
        }
    } else {
        // /api/appliances/{id}
        if ($method === 'GET') {
            $controller->show($id); // Read Single [cite: 78]
        } elseif ($method === 'PUT' || $method === 'PATCH') {
            $controller->update($id); // Update [cite: 103]
        } elseif ($method === 'DELETE') {
            $controller->delete($id); // Delete [cite: 109]
        } else {
            Response::badRequest("Method not supported for this resource.");
        }
    }
} else {
    Response::notFound("API Endpoint not found.");
}

?>