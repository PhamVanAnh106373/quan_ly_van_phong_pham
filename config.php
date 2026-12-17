<?php
// =========================================================================
// CẤU HÌNH HỆ THỐNG SAAS ĐA KHÁCH HÀNG (MULTI-TENANT) TRÊN MICROSOFT AZURE
// =========================================================================
// Khai báo biến môi trường riêng cho từng khách trong Azure App Service:
//   Settings -> Environment variables:
//   TENANT_NAME, TENANT_PLAN, WEB_PLAN_INFO,
//   DB_CPU, DB_RAM, DB_STORAGE_GB, PLAN_PRICE_USD,
//   DB_HOST, DB_NAME, DB_USER, DB_PASS

$app_version    = 'v1.0';
$tenant_name    = getenv('TENANT_NAME') ?: 'Khách hàng 1 - VPP Minh Anh';
$db_cpu         = getenv('DB_CPU') ?: '1 vCore';
$db_ram         = getenv('DB_RAM') ?: '2 GiB';
$db_storage_gb  = (float)(getenv('DB_STORAGE_GB') ?: 20);
$plan_price_usd = getenv('PLAN_PRICE_USD') ?: '$14.71 / tháng';
$web_plan_info  = getenv('WEB_PLAN_INFO') ?: 'Azure App Service Basic B1 (1 vCPU, 1.75 GB RAM — Máy chủ ảo độc lập)';
$tenant_plan    = getenv('TENANT_PLAN') ?: "Gói Cơ bản (Burstable B1ms: {$db_cpu}, {$db_ram} RAM, {$db_storage_gb} GiB SSD)";
$db_quota_mb    = (float)(getenv('DB_QUOTA_MB') ?: ($db_storage_gb * 1024));

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_port = getenv('DB_PORT') ?: '3306';
$db_name = getenv('DB_NAME') ?: 'ql_van_phong_pham';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_ssl  = getenv('DB_SSL')  ?: 'auto';

$pdo = null;
$db_connected = false;
$db_error_message = '';

try {
    $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 5,
    ];

    $isAzureHost = (stripos($db_host, 'azure.com') !== false);
    if ($db_ssl === 'true' || ($db_ssl === 'auto' && $isAzureHost)) {
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
        if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
            $caPath = '/etc/ssl/certs/ca-certificates.crt';
            if (file_exists($caPath)) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
            }
        }
    }

    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
    $db_connected = true;
} catch (PDOException $e) {
    $db_connected = false;
    $db_error_message = $e->getMessage();
}

function init_demo_data(): void {
    if (!isset($_SESSION['demo_initialized'])) {
        $_SESSION['demo_categories'] = [
            ['id' => 1, 'name' => 'Bút viết các loại', 'description' => 'Bút bi, bút gel, bút dạ quang, bút lông bảng'],
            ['id' => 2, 'name' => 'Giấy in & Sổ vở', 'description' => 'Giấy A4, A3, sổ lò xo, giấy ghi chú Post-it'],
            ['id' => 3, 'name' => 'File & Bìa hồ sơ', 'description' => 'Bìa còng, bìa lá, kẹp hồ sơ, túi clear bag'],
            ['id' => 4, 'name' => 'Dụng cụ văn phòng', 'description' => 'Ghim bấm, kẹp bướm, kéo, băng keo, máy tính'],
        ];
        $_SESSION['demo_suppliers'] = [
            ['id' => 1, 'name' => 'Tập đoàn Thiên Long', 'phone' => '1900 866 819', 'email' => 'kinhdoanh@thienlongvn.com', 'address' => 'KCN Tân Tạo, Bình Tân, TP.HCM', 'status' => 'Đang hợp tác'],
            ['id' => 2, 'name' => 'VPP Hồng Hà', 'phone' => '024 3652 4250', 'email' => 'sales@vpphongha.com.vn', 'address' => '25 Lý Thường Kiệt, Hoàn Kiếm, Hà Nội', 'status' => 'Đang hợp tác'],
            ['id' => 3, 'name' => 'Deli Việt Nam', 'phone' => '028 3811 2233', 'email' => 'contact@delivietnam.vn', 'address' => 'Quận Tân Bình, TP.HCM', 'status' => 'Đang hợp tác'],
            ['id' => 4, 'name' => 'Giấy Double A Việt Nam', 'phone' => '024 3772 5588', 'email' => 'orders@doublea.vn', 'address' => 'Cầu Giấy, Hà Nội', 'status' => 'Đang hợp tác'],
        ];
        $_SESSION['demo_products'] = [
            ['id' => 1, 'sku' => 'VPP-001', 'name' => 'Bút bi Thiên Long TL-027 (Xanh)', 'category_id' => 1, 'supplier_id' => 1, 'unit' => 'Cây', 'import_price' => 3500, 'sell_price' => 5000, 'quantity' => 320, 'min_stock' => 50],
            ['id' => 2, 'sku' => 'VPP-002', 'name' => 'Bút dạ quang Thiên Long HL-03 (Vàng)', 'category_id' => 1, 'supplier_id' => 1, 'unit' => 'Cây', 'import_price' => 8000, 'sell_price' => 12000, 'quantity' => 85, 'min_stock' => 30],
            ['id' => 3, 'sku' => 'VPP-003', 'name' => 'Giấy in Double A A4 80gsm (500 tờ)', 'category_id' => 2, 'supplier_id' => 4, 'unit' => 'Ram', 'import_price' => 78000, 'sell_price' => 92000, 'quantity' => 64, 'min_stock' => 20],
            ['id' => 4, 'sku' => 'VPP-004', 'name' => 'Sổ lò xo Hồng Hà B5 200 trang', 'category_id' => 2, 'supplier_id' => 2, 'unit' => 'Quyển', 'import_price' => 22000, 'sell_price' => 32000, 'quantity' => 14, 'min_stock' => 20],
            ['id' => 5, 'sku' => 'VPP-005', 'name' => 'Giấy ghi chú Deli 3x3 inch (100 tờ)', 'category_id' => 2, 'supplier_id' => 3, 'unit' => 'Xấp', 'import_price' => 9500, 'sell_price' => 15000, 'quantity' => 110, 'min_stock' => 25],
            ['id' => 6, 'sku' => 'VPP-006', 'name' => 'Bìa còng bật Thiên Long F4 7cm', 'category_id' => 3, 'supplier_id' => 1, 'unit' => 'Cái', 'import_price' => 34000, 'sell_price' => 48000, 'quantity' => 42, 'min_stock' => 15],
            ['id' => 7, 'sku' => 'VPP-007', 'name' => 'Bìa lá Clear Bag A4 Deli (Xấp 10 cái)', 'category_id' => 3, 'supplier_id' => 3, 'unit' => 'Xấp', 'import_price' => 18000, 'sell_price' => 26000, 'quantity' => 12, 'min_stock' => 20],
            ['id' => 8, 'sku' => 'VPP-008', 'name' => 'Bấm kim số 10 Deli E0222', 'category_id' => 4, 'supplier_id' => 3, 'unit' => 'Cái', 'import_price' => 25000, 'sell_price' => 38000, 'quantity' => 35, 'min_stock' => 15],
            ['id' => 9, 'sku' => 'VPP-009', 'name' => 'Kẹp bướm đen 32mm (Hộp 12 cái)', 'category_id' => 4, 'supplier_id' => 3, 'unit' => 'Hộp', 'import_price' => 14000, 'sell_price' => 22000, 'quantity' => 9, 'min_stock' => 15],
            ['id' => 10, 'sku' => 'VPP-010', 'name' => 'Băng keo trong 4.8cm 100Ya', 'category_id' => 4, 'supplier_id' => 2, 'unit' => 'Cuộn', 'import_price' => 11000, 'sell_price' => 18000, 'quantity' => 0, 'min_stock' => 20],
        ];
        $_SESSION['demo_transactions'] = [
            ['id' => 1, 'code' => 'PN-2026001', 'type' => 'import', 'product_id' => 1, 'product_name' => 'Bút bi Thiên Long TL-027 (Xanh)', 'quantity' => 200, 'staff_name' => 'Quản trị viên VPP', 'note' => 'Nhập bổ sung bút bi đợt tháng 12', 'created_at' => date('Y-m-d 08:30:00')],
            ['id' => 2, 'code' => 'PN-2026002', 'type' => 'import', 'product_id' => 3, 'product_name' => 'Giấy in Double A A4 80gsm (500 tờ)', 'quantity' => 50, 'staff_name' => 'Quản trị viên VPP', 'note' => 'Nhập giấy A4 Double A phục vụ in ấn', 'created_at' => date('Y-m-d 09:15:00')],
            ['id' => 3, 'code' => 'PX-2026001', 'type' => 'export', 'product_id' => 3, 'product_name' => 'Giấy in Double A A4 80gsm (500 tờ)', 'quantity' => 10, 'staff_name' => 'Nguyễn Minh Anh', 'note' => 'Cấp phát cho Phòng Kế toán', 'created_at' => date('Y-m-d 10:20:00')],
            ['id' => 4, 'code' => 'PX-2026002', 'type' => 'export', 'product_id' => 4, 'product_name' => 'Sổ lò xo Hồng Hà B5 200 trang', 'quantity' => 15, 'staff_name' => 'Nguyễn Minh Anh', 'note' => 'Cấp phát cho Phòng Nhân sự', 'created_at' => date('Y-m-d 14:05:00')],
            ['id' => 5, 'code' => 'PX-2026003', 'type' => 'export', 'product_id' => 9, 'product_name' => 'Kẹp bướm đen 32mm (Hộp 12 cái)', 'quantity' => 6, 'staff_name' => 'Nguyễn Minh Anh', 'note' => 'Xuất kẹp hồ sơ cho Phòng Kinh doanh', 'created_at' => date('Y-m-d 15:10:00')],
        ];
        $_SESSION['demo_initialized'] = true;
    }
}

function get_database_usage(?PDO $pdo, bool $db_connected): array {
    if ($db_connected && $pdo) {
        try {
            $row = $pdo->query("
                SELECT
                    COALESCE(ROUND(SUM(data_length + index_length) / 1024 / 1024, 3), 0) AS used_mb,
                    COALESCE(SUM(table_rows), 0) AS total_rows,
                    COUNT(*) AS table_count
                FROM information_schema.TABLES
                WHERE table_schema = DATABASE()
            ")->fetch();
            return [
                'used_mb' => (float)($row['used_mb'] ?? 0),
                'total_rows' => (int)($row['total_rows'] ?? 0),
                'table_count' => (int)($row['table_count'] ?? 0),
                'source' => 'Azure MySQL thực tế'
            ];
        } catch (Throwable $e) {
            // fallback
        }
    }
    return [
        'used_mb' => 0.125,
        'total_rows' => 25,
        'table_count' => 5,
        'source' => 'Chế độ dữ liệu mẫu'
    ];
}

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function vnd($amount): string {
    return number_format((float)$amount, 0, ',', '.') . ' đ';
}
