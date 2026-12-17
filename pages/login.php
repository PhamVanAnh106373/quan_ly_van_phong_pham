<?php
session_start();
require_once __DIR__ . '/../config.php';

if (isset($_SESSION['user'])) {
    header('Location: ../ql_van_phong_pham.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($db_connected && $pdo) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && ($user['password'] === $password || password_verify($password, $user['password']))) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role' => $user['role'],
            ];
            header('Location: ../ql_van_phong_pham.php');
            exit;
        }
        $error = 'Tên đăng nhập hoặc mật khẩu không chính xác!';
    } else {
        if (($username === 'admin' || $username === 'nhanvien') && $password === '123456') {
            $_SESSION['user'] = [
                'id' => 1,
                'username' => $username,
                'full_name' => $username === 'admin' ? 'Quản trị viên VPP' : 'Nguyễn Minh Anh',
                'role' => $username === 'admin' ? 'Admin' : 'Thủ kho',
            ];
            header('Location: ../ql_van_phong_pham.php');
            exit;
        }
        $error = 'Sai tài khoản! Hãy dùng admin / 123456 để đăng nhập.';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - <?= e($tenant_name) ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="../css/login.css">
</head>
<body class="login-body">
    <div class="login-card">
        <div class="login-brand">
            <div class="brand-logo-lg">VP</div>
            <h1>VPP SmartStock</h1>
            <p><?= e($tenant_name) ?></p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="login-form">
            <div class="form-group">
                <label for="username">Tên đăng nhập</label>
                <input type="text" id="username" name="username" value="admin" placeholder="Nhập tên đăng nhập" required>
            </div>
            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" value="123456" placeholder="Nhập mật khẩu" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Đăng nhập hệ thống</button>
        </form>

        <div class="login-hint">
            <span>Tài khoản mẫu: <strong>admin</strong> / Mật khẩu: <strong>123456</strong></span>
            <span class="db-pill <?= $db_connected ? 'pill-online' : 'pill-demo' ?>">
                <?= $db_connected ? '● Đã kết nối Azure MySQL (' . e($db_name) . ')' : '● Chế độ Demo (Chưa nối MySQL)' ?>
            </span>
        </div>
    </div>
</body>
</html>
