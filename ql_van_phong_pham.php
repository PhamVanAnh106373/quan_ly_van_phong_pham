<?php
session_start();
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user'])) {
    header('Location: pages/login.php');
    exit;
}

if (!$db_connected) {
    init_demo_data();
}

$page = $_GET['page'] ?? 'dashboard';
$allowed_pages = [
    'dashboard'    => 'Tổng quan kho văn phòng phẩm',
    'san_pham'     => 'Quản lý danh mục & sản phẩm VPP',
    'nhap_xuat'    => 'Quản lý Nhập / Xuất kho',
    'nha_cung_cap' => 'Quản lý Nhà cung cấp',
    'tai_nguyen'   => 'Dung lượng & Hạ tầng Cloud',
];
if (!array_key_exists($page, $allowed_pages)) {
    $page = 'dashboard';
}
$page_title = $allowed_pages[$page];

$flash_message = $_SESSION['flash_message'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

// Xử lý các thao tác Thêm / Sửa / Xóa / Lập phiếu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_product') {
            $sku = trim($_POST['sku']);
            $name = trim($_POST['name']);
            $category_id = (int)$_POST['category_id'];
            $supplier_id = (int)$_POST['supplier_id'];
            $unit = trim($_POST['unit']);
            $import_price = (float)$_POST['import_price'];
            $sell_price = (float)$_POST['sell_price'];
            $quantity = (int)$_POST['quantity'];
            $min_stock = (int)$_POST['min_stock'];

            if ($db_connected && $pdo) {
                $stmt = $pdo->prepare('INSERT INTO products (sku, name, category_id, supplier_id, unit, import_price, sell_price, quantity, min_stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$sku, $name, $category_id, $supplier_id, $unit, $import_price, $sell_price, $quantity, $min_stock]);
            } else {
                $newId = count($_SESSION['demo_products']) ? max(array_column($_SESSION['demo_products'], 'id')) + 1 : 1;
                $_SESSION['demo_products'][] = [
                    'id' => $newId, 'sku' => $sku, 'name' => $name, 'category_id' => $category_id,
                    'supplier_id' => $supplier_id, 'unit' => $unit, 'import_price' => $import_price,
                    'sell_price' => $sell_price, 'quantity' => $quantity, 'min_stock' => $min_stock
                ];
            }
            $_SESSION['flash_message'] = 'Đã thêm sản phẩm [' . $name . '] thành công!';
            $_SESSION['flash_type'] = 'success';
            header('Location: ql_van_phong_pham.php?page=san_pham');
            exit;
        }

        if ($action === 'edit_product') {
            $id = (int)$_POST['id'];
            $sku = trim($_POST['sku']);
            $name = trim($_POST['name']);
            $category_id = (int)$_POST['category_id'];
            $supplier_id = (int)$_POST['supplier_id'];
            $unit = trim($_POST['unit']);
            $import_price = (float)$_POST['import_price'];
            $sell_price = (float)$_POST['sell_price'];
            $quantity = (int)$_POST['quantity'];
            $min_stock = (int)$_POST['min_stock'];

            if ($db_connected && $pdo) {
                $stmt = $pdo->prepare('UPDATE products SET sku=?, name=?, category_id=?, supplier_id=?, unit=?, import_price=?, sell_price=?, quantity=?, min_stock=? WHERE id=?');
                $stmt->execute([$sku, $name, $category_id, $supplier_id, $unit, $import_price, $sell_price, $quantity, $min_stock, $id]);
            } else {
                foreach ($_SESSION['demo_products'] as &$p) {
                    if ((int)$p['id'] === $id) {
                        $p['sku'] = $sku; $p['name'] = $name; $p['category_id'] = $category_id;
                        $p['supplier_id'] = $supplier_id; $p['unit'] = $unit;
                        $p['import_price'] = $import_price; $p['sell_price'] = $sell_price;
                        $p['quantity'] = $quantity; $p['min_stock'] = $min_stock;
                        break;
                    }
                }
                unset($p);
            }
            $_SESSION['flash_message'] = 'Đã cập nhật sản phẩm [' . $name . ']!';
            $_SESSION['flash_type'] = 'success';
            header('Location: ql_van_phong_pham.php?page=san_pham');
            exit;
        }

        if ($action === 'delete_product') {
            $id = (int)$_POST['id'];
            if ($db_connected && $pdo) {
                $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
                $stmt->execute([$id]);
            } else {
                $_SESSION['demo_products'] = array_values(array_filter($_SESSION['demo_products'], fn($p) => (int)$p['id'] !== $id));
            }
            $_SESSION['flash_message'] = 'Đã xóa sản phẩm khỏi hệ thống.';
            $_SESSION['flash_type'] = 'success';
            header('Location: ql_van_phong_pham.php?page=san_pham');
            exit;
        }

        if ($action === 'create_transaction') {
            $type = $_POST['type'] === 'export' ? 'export' : 'import';
            $product_id = (int)$_POST['product_id'];
            $qty = max(1, (int)$_POST['quantity']);
            $note = trim($_POST['note']);
            $staff = $_SESSION['user']['full_name'] ?? 'Quản trị viên';
            $prefix = $type === 'import' ? 'PN-' : 'PX-';
            $code = $prefix . date('YmdHis');

            if ($db_connected && $pdo) {
                $pdo->beginTransaction();
                $pStmt = $pdo->prepare('SELECT quantity, name FROM products WHERE id = ? FOR UPDATE');
                $pStmt->execute([$product_id]);
                $prod = $pStmt->fetch();
                if (!$prod) {
                    throw new Exception('Không tìm thấy sản phẩm.');
                }
                if ($type === 'export' && (int)$prod['quantity'] < $qty) {
                    throw new Exception('Tồn kho không đủ để xuất (Hiện còn ' . $prod['quantity'] . ').');
                }
                $newQty = $type === 'import' ? ($prod['quantity'] + $qty) : ($prod['quantity'] - $qty);
                $uStmt = $pdo->prepare('UPDATE products SET quantity = ? WHERE id = ?');
                $uStmt->execute([$newQty, $product_id]);

                $tStmt = $pdo->prepare('INSERT INTO stock_transactions (code, type, product_id, quantity, staff_name, note) VALUES (?, ?, ?, ?, ?, ?)');
                $tStmt->execute([$code, $type, $product_id, $qty, $staff, $note]);
                $pdo->commit();
            } else {
                $prodName = '';
                foreach ($_SESSION['demo_products'] as &$p) {
                    if ((int)$p['id'] === $product_id) {
                        if ($type === 'export' && (int)$p['quantity'] < $qty) {
                            throw new Exception('Tồn kho không đủ để xuất (Hiện còn ' . $p['quantity'] . ').');
                        }
                        $p['quantity'] = $type === 'import' ? ($p['quantity'] + $qty) : ($p['quantity'] - $qty);
                        $prodName = $p['name'];
                        break;
                    }
                }
                unset($p);
                array_unshift($_SESSION['demo_transactions'], [
                    'id' => time(), 'code' => $code, 'type' => $type, 'product_id' => $product_id,
                    'product_name' => $prodName, 'quantity' => $qty, 'staff_name' => $staff,
                    'note' => $note, 'created_at' => date('Y-m-d H:i:s')
                ]);
            }
            $_SESSION['flash_message'] = 'Lập phiếu ' . $code . ' thành công!';
            $_SESSION['flash_type'] = 'success';
            header('Location: ql_van_phong_pham.php?page=nhap_xuat');
            exit;
        }

        if ($action === 'add_supplier') {
            $name = trim($_POST['name']);
            $phone = trim($_POST['phone']);
            $email = trim($_POST['email']);
            $address = trim($_POST['address']);

            if ($db_connected && $pdo) {
                $stmt = $pdo->prepare('INSERT INTO suppliers (name, phone, email, address) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $phone, $email, $address]);
            } else {
                $newId = count($_SESSION['demo_suppliers']) ? max(array_column($_SESSION['demo_suppliers'], 'id')) + 1 : 1;
                $_SESSION['demo_suppliers'][] = [
                    'id' => $newId, 'name' => $name, 'phone' => $phone,
                    'email' => $email, 'address' => $address, 'status' => 'Đang hợp tác'
                ];
            }
            $_SESSION['flash_message'] = 'Đã thêm nhà cung cấp [' . $name . ']!';
            $_SESSION['flash_type'] = 'success';
            header('Location: ql_van_phong_pham.php?page=nha_cung_cap');
            exit;
        }
    } catch (Exception $ex) {
        if ($db_connected && $pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash_message'] = 'Lỗi: ' . $ex->getMessage();
        $_SESSION['flash_type'] = 'danger';
        header('Location: ql_van_phong_pham.php?page=' . $page);
        exit;
    }
}

// Tải dữ liệu hiển thị
if ($db_connected && $pdo) {
    $categories = $pdo->query('SELECT * FROM categories ORDER BY id ASC')->fetchAll();
    $suppliers = $pdo->query('SELECT * FROM suppliers ORDER BY id ASC')->fetchAll();
    $products = $pdo->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
    $transactions = $pdo->query('
        SELECT t.*, p.name AS product_name
        FROM stock_transactions t
        JOIN products p ON p.id = t.product_id
        ORDER BY t.id DESC
    ')->fetchAll();
} else {
    $categories = $_SESSION['demo_categories'];
    $suppliers = $_SESSION['demo_suppliers'];
    $products = $_SESSION['demo_products'];
    $transactions = $_SESSION['demo_transactions'];
}

$db_usage = get_database_usage($pdo, $db_connected);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . "/pages/{$page}.php";
require_once __DIR__ . '/includes/footer.php';
