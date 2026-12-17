<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> - <?= e($tenant_name) ?></title>
    <link rel="stylesheet" href="main.css">
    <link rel="stylesheet" href="css/components.css">
</head>
<body>
<div class="app-layout">
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="brand-logo">VP</div>
            <div>
                <div class="brand-name">VPP SmartStock</div>
                <div class="brand-sub">SaaS <?= e($app_version) ?> • Azure</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="ql_van_phong_pham.php?page=dashboard" class="nav-item <?= $page === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span>
                <span>Tổng quan</span>
            </a>
            <a href="ql_van_phong_pham.php?page=san_pham" class="nav-item <?= $page === 'san_pham' ? 'active' : '' ?>">
                <span class="nav-icon">📦</span>
                <span>Sản phẩm VPP</span>
            </a>
            <a href="ql_van_phong_pham.php?page=nhap_xuat" class="nav-item <?= $page === 'nhap_xuat' ? 'active' : '' ?>">
                <span class="nav-icon">🔄</span>
                <span>Nhập / Xuất kho</span>
            </a>
            <a href="ql_van_phong_pham.php?page=nha_cung_cap" class="nav-item <?= $page === 'nha_cung_cap' ? 'active' : '' ?>">
                <span class="nav-icon">🏢</span>
                <span>Nhà cung cấp</span>
            </a>
            <a href="ql_van_phong_pham.php?page=tai_nguyen" class="nav-item <?= $page === 'tai_nguyen' ? 'active' : '' ?>">
                <span class="nav-icon">☁️</span>
                <span>Dung lượng Cloud</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="cloud-badge">
                <span class="status-dot <?= $db_connected ? 'dot-green' : 'dot-amber' ?>"></span>
                <div>
                    <div class="cloud-title"><?= $db_connected ? 'Azure MySQL Online' : 'Chế độ Dữ liệu mẫu' ?></div>
                    <div class="cloud-desc"><?= e($db_name) ?> • <?= number_format($db_usage['used_mb'], 3) ?> MB</div>
                </div>
            </div>
            <a href="logout.php" class="btn-logout">Đăng xuất</a>
        </div>
    </aside>

    <div class="main-wrapper">
        <header class="topbar">
            <div>
                <h2 class="page-heading"><?= e($page_title) ?></h2>
                <p class="page-subtitle"><?= e($tenant_name) ?> — <?= e($tenant_plan) ?></p>
            </div>
            <div class="topbar-right">
                <div class="user-chip">
                    <div class="user-avatar"><?= strtoupper(substr($_SESSION['user']['username'] ?? 'A', 0, 1)) ?></div>
                    <div>
                        <div class="user-name"><?= e($_SESSION['user']['full_name'] ?? 'Quản trị viên') ?></div>
                        <div class="user-role"><?= e($_SESSION['user']['role'] ?? 'Admin') ?></div>
                    </div>
                </div>
            </div>
        </header>

        <main class="content-area">
            <?php if (!empty($flash_message)): ?>
                <div class="alert alert-<?= e($flash_type) ?>">
                    <?= e($flash_message) ?>
                </div>
            <?php endif; ?>
