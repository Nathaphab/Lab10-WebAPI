<?php
// src/ApplianceController.php

class ApplianceController {
    private $db;
    private $table_name = "appliances"; // ตารางสินค้า

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * ดึงข้อมูลสินค้าทั้งหมด พร้อมรองรับการค้นหา กรอง และแบ่งหน้า (Read All/Search)
     * GET /api/appliances?category=...&min_price=...&sort=...&page=...
     */
    public function index() {
        $conn = $this->db->getConnection();
        
        // 1. การสร้างเงื่อนไข WHERE และ PAGING
        $conditions = [];
        $params = [];
        $query_parts = [];

        // กรองตาม category
        if (!empty($_GET['category'])) {
            $conditions[] = "category = ?";
            $params[] = $_GET['category'];
        }

        // กรองตามช่วงราคา
        if (!empty($_GET['min_price'])) {
            $conditions[] = "price >= ?";
            $params[] = (float)$_GET['min_price'];
        }
        if (!empty($_GET['max_price'])) {
            $conditions[] = "price <= ?";
            $params[] = (float)$_GET['max_price'];
        }
        
        $where_clause = count($conditions) > 0 ? " WHERE " . implode(' AND ', $conditions) : "";
        
        // 2. การจัดการ Sorting
        $order = "created_at DESC";
        if (!empty($_GET['sort'])) {
            switch ($_GET['sort']) {
                case 'price_asc':
                    $order = "price ASC";
                    break;
                case 'price_desc':
                    $order = "price DESC";
                    break;
                case 'name_asc':
                    $order = "name ASC";
                    break;
                // สามารถเพิ่มเงื่อนไขการเรียงลำดับอื่น ๆ ได้
            }
        }
        
        // 3. การจัดการ Pagination
        $page = (int)($_GET['page'] ?? 1);
        $per_page = (int)($_GET['per_page'] ?? 10);
        $offset = ($page - 1) * $per_page;
        $limit_clause = " LIMIT {$offset}, {$per_page}";
        
        // 4. สร้าง Query ที่สมบูรณ์
        $query = "SELECT * FROM " . $this->table_name . $where_clause . " ORDER BY " . $order . $limit_clause;

        try {
            $stmt = $conn->prepare($query);
            // ผูกค่า params (สำหรับ WHERE clause)
            $stmt->execute($params);
            $appliances = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // TODO: หากต้องการส่งข้อมูล pagination metadata กลับไปด้วย ต้อง Query นับจำนวน Total Record ด้วย

            Response::ok($appliances); // ส่งข้อมูลกลับด้วย 200 OK
        } catch (PDOException $e) {
            // Error 500 สำหรับข้อผิดพลาดที่ไม่คาดคิด
            Response::json(["error" => "Internal Server Error", "detail" => $e->getMessage()], 500); 
        }
    }

    /**
     * ดึงข้อมูลสินค้าเฉพาะรายการ (Read Single)
     * GET /api/appliances/{id}
     */
    public function show($id) {
        $conn = $this->db->getConnection();
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";

        try {
            $stmt = $conn->prepare($query);
            $stmt->bindParam(1, $id, PDO::PARAM_INT);
            $stmt->execute();
            $appliance = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($appliance) {
                Response::ok($appliance); // 200 OK
            } else {
                Response::notFound("Appliance ID {$id} not found"); // 404 Not Found
            }
        } catch (PDOException $e) {
            Response::json(["error" => "Internal Server Error", "detail" => $e->getMessage()], 500);
        }
    }

    /**
     * สร้างสินค้าใหม่ (Create)
     * POST /api/appliances
     */
    public function create() {
        $data = json_decode(file_get_contents("php://input"), true);
        $conn = $this->db->getConnection();

        // 1. Basic Validation (ตรวจสอบข้อมูลหลัก)
        if (empty($data['sku']) || empty($data['name']) || empty($data['price']) || empty($data['brand']) || empty($data['category'])) {
            Response::badRequest("Validation failed: Missing required fields (sku, name, brand, category, price)");
        }
        if ((float)$data['price'] < 0) {
            Response::badRequest("Validation failed", ["price" => "must be >= 0"]);
        }

        // 2. ตรวจสอบ SKU ซ้ำ (409 Conflict)
        $check_sku_query = "SELECT id FROM " . $this->table_name . " WHERE sku = ? LIMIT 1";
        $stmt_check = $conn->prepare($check_sku_query);
        $stmt_check->bindParam(1, $data['sku']);
        $stmt_check->execute();
        if ($stmt_check->rowCount() > 0) {
            Response::conflict("SKU already exists");
        }

        // 3. INSERT ข้อมูล
        $query = "INSERT INTO " . $this->table_name . " 
                  (sku, name, brand, category, price, stock, warranty_months, energy_rating) 
                  VALUES (:sku, :name, :brand, :category, :price, :stock, :warranty_months, :energy_rating)";

        try {
            $stmt = $conn->prepare($query);

            // เตรียมค่าสำหรับ Binding
            $stock = $data['stock'] ?? 0;
            $warranty = $data['warranty_months'] ?? 12;
            $energy = $data['energy_rating'] ?? null;

            // Bind values
            $stmt->bindParam(':sku', $data['sku']);
            $stmt->bindParam(':name', $data['name']);
            $stmt->bindParam(':brand', $data['brand']);
            $stmt->bindParam(':category', $data['category']);
            $stmt->bindParam(':price', $data['price']);
            $stmt->bindParam(':stock', $stock, PDO::PARAM_INT);
            $stmt->bindParam(':warranty_months', $warranty, PDO::PARAM_INT);
            $stmt->bindParam(':energy_rating', $energy, PDO::PARAM_INT);

            $stmt->execute();
            $new_id = $conn->lastInsertId();

            // ดึงข้อมูลที่สร้างใหม่กลับไปแสดง
            $this->show($new_id); // ใช้ show() เพื่อดึงข้อมูลล่าสุด (รวม created_at/updated_at) และส่ง 200 OK (แต่ควรส่ง 201)

        } catch (PDOException $e) {
            // ข้อผิดพลาดในการบันทึกข้อมูล
            Response::json(["error" => "Internal Server Error during creation", "detail" => $e->getMessage()], 500);
        }
    }

    /**
     * แก้ไขสินค้า (Update)
     * PUT/PATCH /api/appliances/{id}
     */
    public function update($id) {
        $data = json_decode(file_get_contents("php://input"), true);
        $conn = $this->db->getConnection();

        // 1. ตรวจสอบว่ามี id นี้หรือไม่ (404 Not Found)
        $check_id_query = "SELECT id, sku FROM " . $this->table_name . " WHERE id = ?";
        $stmt_check = $conn->prepare($check_id_query);
        $stmt_check->bindParam(1, $id, PDO::PARAM_INT);
        $stmt_check->execute();
        $existing_product = $stmt_check->fetch(PDO::FETCH_ASSOC);
        if (!$existing_product) {
            Response::notFound("Appliance ID {$id} not found");
        }

        // 2. สร้าง Query แบบ Dynamic (อนุญาตแก้ไขเฉพาะฟิลด์ที่ส่งมา)
        $set_parts = [];
        $params = ['id' => $id];
        
        foreach ($data as $key => $value) {
            // ไม่ต้องอัพเดต id, created_at
            if ($key !== 'id' && $key !== 'created_at' && $key !== 'updated_at') {
                // Validation เฉพาะบางฟิลด์
                if ($key === 'price' && (float)$value < 0) {
                    Response::badRequest("Validation failed", ["price" => "must be >= 0"]);
                }
                
                // ตรวจสอบ SKU ซ้ำ (ยกเว้น SKU เดิมของตัวเอง)
                if ($key === 'sku' && $value !== $existing_product['sku']) {
                    $check_sku_query = "SELECT id FROM " . $this->table_name . " WHERE sku = ? AND id != ?";
                    $stmt_sku = $conn->prepare($check_sku_query);
                    $stmt_sku->execute([$value, $id]);
                    if ($stmt_sku->rowCount() > 0) {
                        Response::conflict("SKU already exists");
                    }
                }
                
                $set_parts[] = "{$key} = :{$key}";
                $params[$key] = $value;
            }
        }

        if (empty($set_parts)) {
            Response::badRequest("No data provided for update.");
        }

        $query = "UPDATE " . $this->table_name . " SET " . implode(', ', $set_parts) . " WHERE id = :id";
        
        try {
            $stmt = $conn->prepare($query);
            $stmt->execute($params);

            // ดึงข้อมูลล่าสุดกลับไปแสดง
            $this->show($id); // ใช้ show() เพื่อดึงข้อมูลล่าสุด
            
        } catch (PDOException $e) {
            Response::json(["error" => "Internal Server Error during update", "detail" => $e->getMessage()], 500);
        }
    }

    /**
     * ลบสินค้า (Delete)
     * DELETE /api/appliances/{id}
     */
    public function delete($id) {
        $conn = $this->db->getConnection();

        // 1. ตรวจสอบว่ามี id นี้หรือไม่ (404 Not Found)
        $check_id_query = "SELECT id FROM " . $this->table_name . " WHERE id = ?";
        $stmt_check = $conn->prepare($check_id_query);
        $stmt_check->bindParam(1, $id, PDO::PARAM_INT);
        $stmt_check->execute();
        if ($stmt_check->rowCount() === 0) {
            Response::notFound("Appliance ID {$id} not found");
        }

        // 2. DELETE ข้อมูล
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        
        try {
            $stmt = $conn->prepare($query);
            $stmt->bindParam(1, $id, PDO::PARAM_INT);
            $stmt->execute();
            
            Response::ok(["message" => "Deleted"]); // 200 OK
            
        } catch (PDOException $e) {
            Response::json(["error" => "Internal Server Error during deletion", "detail" => $e->getMessage()], 500);
        }
    }
}