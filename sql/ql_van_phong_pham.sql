-- Cơ sở dữ liệu Hệ thống SaaS Quản lý Văn phòng phẩm
-- Chạy script này trên từng Database riêng (db_vpp_khach1, db_vpp_khach2)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role VARCHAR(30) DEFAULT 'Quản trị viên',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(100) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    status VARCHAR(30) DEFAULT 'Đang hợp tác',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    category_id INT NOT NULL,
    supplier_id INT DEFAULT NULL,
    unit VARCHAR(30) NOT NULL DEFAULT 'Cái',
    import_price DECIMAL(12,0) NOT NULL DEFAULT 0,
    sell_price DECIMAL(12,0) NOT NULL DEFAULT 0,
    quantity INT NOT NULL DEFAULT 0,
    min_stock INT NOT NULL DEFAULT 20,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    type ENUM('import', 'export') NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    staff_name VARCHAR(100) NOT NULL,
    note VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username, password, full_name, role) VALUES
('admin', '123456', 'Quản trị viên VPP', 'Admin'),
('nhanvien', '123456', 'Nguyễn Minh Anh', 'Thủ kho')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

INSERT INTO categories (id, name, description) VALUES
(1, 'Bút viết các loại', 'Bút bi, bút gel, bút dạ quang, bút lông bảng'),
(2, 'Giấy in & Sổ vở', 'Giấy A4, A3, sổ lò xo, giấy ghi chú Post-it'),
(3, 'File & Bìa hồ sơ', 'Bìa còng, bìa lá, kẹp hồ sơ, túi clear bag'),
(4, 'Dụng cụ văn phòng', 'Ghim bấm, kẹp bướm, kéo, băng keo, máy tính bỏ túi')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO suppliers (id, name, phone, email, address, status) VALUES
(1, 'Tập đoàn Thiên Long', '1900 866 819', 'kinhdoanh@thienlongvn.com', 'KCN Tân Tạo, Bình Tân, TP.HCM', 'Đang hợp tác'),
(2, 'VPP Hồng Hà', '024 3652 4250', 'sales@vpphongha.com.vn', '25 Lý Thường Kiệt, Hoàn Kiếm, Hà Nội', 'Đang hợp tác'),
(3, 'Deli Việt Nam', '028 3811 2233', 'contact@delivietnam.vn', 'Quận Tân Bình, TP.HCM', 'Đang hợp tác'),
(4, 'Giấy Double A Việt Nam', '024 3772 5588', 'orders@doublea.vn', 'Cầu Giấy, Hà Nội', 'Đang hợp tác')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO products (sku, name, category_id, supplier_id, unit, import_price, sell_price, quantity, min_stock) VALUES
('VPP-001', 'Bút bi Thiên Long TL-027 (Xanh)', 1, 1, 'Cây', 3500, 5000, 320, 50),
('VPP-002', 'Bút dạ quang Thiên Long HL-03 (Vàng)', 1, 1, 'Cây', 8000, 12000, 85, 30),
('VPP-003', 'Giấy in Double A A4 80gsm (500 tờ)', 2, 4, 'Ram', 78000, 92000, 64, 20),
('VPP-004', 'Sổ lò xo Hồng Hà B5 200 trang', 2, 2, 'Quyển', 22000, 32000, 14, 20),
('VPP-005', 'Giấy ghi chú Deli 3x3 inch (100 tờ)', 2, 3, 'Xấp', 9500, 15000, 110, 25),
('VPP-006', 'Bìa còng bật Thiên Long F4 7cm', 3, 1, 'Cái', 34000, 48000, 42, 15),
('VPP-007', 'Bìa lá Clear Bag A4 Deli (Xấp 10 cái)', 3, 3, 'Xấp', 18000, 26000, 12, 20),
('VPP-008', 'Bấm kim số 10 Deli E0222', 4, 3, 'Cái', 25000, 38000, 35, 15),
('VPP-009', 'Kẹp bướm đen 32mm (Hộp 12 cái)', 4, 3, 'Hộp', 14000, 22000, 9, 15),
('VPP-010', 'Băng keo trong 4.8cm 100Ya', 4, 2, 'Cuộn', 11000, 18000, 0, 20)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO stock_transactions (code, type, product_id, quantity, staff_name, note) VALUES
('PN-2026001', 'import', 1, 200, 'Quản trị viên VPP', 'Nhập bổ sung bút bi đợt tháng 12'),
('PN-2026002', 'import', 3, 50, 'Quản trị viên VPP', 'Nhập giấy A4 Double A phục vụ in ấn'),
('PX-2026001', 'export', 3, 10, 'Nguyễn Minh Anh', 'Cấp phát cho Phòng Kế toán'),
('PX-2026002', 'export', 4, 15, 'Nguyễn Minh Anh', 'Cấp phát cho Phòng Nhân sự'),
('PX-2026003', 'export', 9, 6, 'Nguyễn Minh Anh', 'Xuất kẹp hồ sơ cho Phòng Kinh doanh');

SET FOREIGN_KEY_CHECKS = 1;
