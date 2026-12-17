<?php
$used_pct = $db_quota_mb > 0 ? min(100, round(($db_usage['used_mb'] / $db_quota_mb) * 100, 4)) : 0;
$table_details = [];
if ($db_connected && $pdo) {
    try {
        $table_details = $pdo->query("
            SELECT
                table_name AS tbl_name,
                table_rows AS tbl_rows,
                ROUND((data_length + index_length) / 1024, 2) AS size_kb
            FROM information_schema.TABLES
            WHERE table_schema = DATABASE()
            ORDER BY (data_length + index_length) DESC
        ")->fetchAll();
    } catch (Throwable $e) {
        $table_details = [];
    }
}

// Danh sách các gói mở rộng Database trả phí tương ứng Azure Database for MySQL Flexible Server
$upgrade_plans = [
    [
        'code' => 'B1ms',
        'name' => 'Gói Cơ bản (Burstable B1ms)',
        'cpu' => '1 vCore',
        'ram' => '2 GiB',
        'storage' => '20 GiB SSD',
        'storage_gb' => 20,
        'price_usd' => '$14.71 / tháng',
        'price_vnd' => '~370.000 đ / tháng',
        'desc' => 'Phù hợp cửa hàng VPP nhỏ, lưu trữ cơ bản',
    ],
    [
        'code' => 'B2s',
        'name' => 'Gói Tiêu chuẩn (Burstable B2s)',
        'cpu' => '2 vCores',
        'ram' => '4 GiB',
        'storage' => '64 GiB SSD',
        'storage_gb' => 64,
        'price_usd' => '$56.00 / tháng',
        'price_vnd' => '~1.400.000 đ / tháng',
        'desc' => 'Tăng gấp đôi CPU, RAM và mở rộng lưu trữ lên 64 GiB',
    ],
    [
        'code' => 'B4ms',
        'name' => 'Gói Nâng cao (Burstable B4ms)',
        'cpu' => '4 vCores',
        'ram' => '16 GiB',
        'storage' => '128 GiB SSD',
        'storage_gb' => 128,
        'price_usd' => '$195.00 / tháng',
        'price_vnd' => '~4.880.000 đ / tháng',
        'desc' => 'Đáp ứng nhiều chi nhánh truy cập đồng thời tốc độ cao',
    ],
    [
        'code' => 'D2ds_v4',
        'name' => 'Gói Doanh nghiệp (General Purpose D2ds_v4)',
        'cpu' => '2 vCores (Dedicated)',
        'ram' => '8 GiB',
        'storage' => '256 GiB SSD',
        'storage_gb' => 256,
        'price_usd' => '$240.00 / tháng',
        'price_vnd' => '~6.000.000 đ / tháng',
        'desc' => 'Hiệu năng ổn định chuyên dụng, hỗ trợ sao lưu nâng cao',
    ],
];
?>

<div id="upgradeNotice" class="alert alert-success" style="display:none;"></div>

<!-- 4 Thẻ thông số tách riêng: CPU / RAM / Storage / Giá gói -->
<section class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">CPU Database (vCore)</div>
        <div class="kpi-value text-blue"><?= e($db_cpu) ?></div>
        <div class="kpi-meta">Cấp phát riêng cho <?= e($db_name) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Bộ nhớ RAM Database</div>
        <div class="kpi-value text-green"><?= e($db_ram) ?></div>
        <div class="kpi-meta">Tài nguyên độc lập từng khách hàng</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Dung lượng Storage</div>
        <div class="kpi-value"><?= e((string)$db_storage_gb) ?> GiB</div>
        <div class="kpi-meta">Đã dùng: <strong><?= number_format($db_usage['used_mb'], 3) ?> MB</strong> / <?= number_format($db_quota_mb, 0) ?> MB</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Chi phí gói đang thuê</div>
        <div class="kpi-value text-amber"><?= e($plan_price_usd) ?></div>
        <div class="kpi-meta">Muốn tăng cấu hình phải trả thêm phí</div>
    </div>
</section>

<!-- Chi tiết hạ tầng độc lập & Dung lượng từng bảng -->
<div class="dashboard-grid">
    <section class="card">
        <div class="card-header">
            <h3>Thông tin hạ tầng độc lập của khách hàng</h3>
            <span class="badge <?= $db_connected ? 'badge-success' : 'badge-warning' ?>"><?= e($db_usage['source']) ?></span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <tbody>
                    <tr><td class="text-muted"><strong>Đơn vị thuê (Tenant)</strong></td><td><strong><?= e($tenant_name) ?></strong></td></tr>
                    <tr><td class="text-muted"><strong>Máy chủ Web độc lập</strong></td><td><?= e($web_plan_info) ?></td></tr>
                    <tr><td class="text-muted"><strong>Phiên bản phần mềm SaaS</strong></td><td><span class="badge badge-success"><?= e($app_version) ?> (CI/CD GitHub)</span></td></tr>
                    <tr><td class="text-muted"><strong>Gói Database hiện tại</strong></td><td><?= e($tenant_plan) ?></td></tr>
                    <tr><td class="text-muted"><strong>Máy chủ Azure MySQL</strong></td><td><code><?= e($db_host) ?></code></td></tr>
                    <tr><td class="text-muted"><strong>Tên Database riêng</strong></td><td><strong><?= e($db_name) ?></strong></td></tr>
                    <tr>
                        <td class="text-muted"><strong>Dung lượng DB đã dùng</strong></td>
                        <td>
                            <strong><?= number_format($db_usage['used_mb'], 3) ?> MB</strong> / <?= number_format($db_quota_mb, 0) ?> MB (<?= $used_pct ?>%)
                            <div class="progress-track" style="margin-top: 8px;">
                                <div class="progress-fill" style="width: <?= max($used_pct, 3) ?>%;"></div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <h3>Chi tiết dung lượng từng bảng</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tên bảng</th>
                        <th>Số bản ghi</th>
                        <th>Dung lượng (KB)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($table_details)): ?>
                        <tr><td><code>products</code></td><td><?= count($products) ?></td><td><strong>32.00 KB</strong></td></tr>
                        <tr><td><code>stock_transactions</code></td><td><?= count($transactions) ?></td><td><strong>32.00 KB</strong></td></tr>
                        <tr><td><code>suppliers</code></td><td><?= count($suppliers) ?></td><td><strong>16.00 KB</strong></td></tr>
                        <tr><td><code>categories</code></td><td><?= count($categories) ?></td><td><strong>16.00 KB</strong></td></tr>
                        <tr><td><code>users</code></td><td>2</td><td><strong>32.00 KB</strong></td></tr>
                    <?php else: ?>
                        <?php foreach ($table_details as $td): ?>
                            <tr>
                                <td><code><?= e($td['tbl_name']) ?></code></td>
                                <td><?= (int)$td['tbl_rows'] ?></td>
                                <td><strong><?= number_format((float)$td['size_kb'], 2) ?> KB</strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<!-- Bảng Gói tài nguyên & Nâng cấp trả phí (Mở rộng riêng từng khách) -->
<section class="card mt-20">
    <div class="card-header">
        <div>
            <h3>Gói tài nguyên &amp; Nâng cấp Database trả phí (Scale-up độc lập)</h3>
            <p class="text-muted" style="font-size:12px; margin-top:4px;">
                Mỗi khách hàng sử dụng một Azure MySQL Server riêng biệt. Khi nâng cấp CPU, RAM hoặc Storage cho
                <strong><?= e($tenant_name) ?></strong>, chi phí sẽ tính riêng và hoàn toàn không ảnh hưởng tới khách hàng khác.
            </p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Gói dịch vụ (Azure MySQL)</th>
                    <th>CPU</th>
                    <th>RAM</th>
                    <th>Storage</th>
                    <th>Chi phí / tháng (Trả phí)</th>
                    <th>Mô tả</th>
                    <th class="text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($upgrade_plans as $pl):
                    $isCurrent = (stripos($tenant_plan, $pl['code']) !== false) ||
                                 ($pl['cpu'] === $db_cpu && $pl['ram'] === $db_ram && (float)$pl['storage_gb'] === (float)$db_storage_gb);
                ?>
                    <tr>
                        <td><strong><?= e($pl['name']) ?></strong></td>
                        <td><strong><?= e($pl['cpu']) ?></strong></td>
                        <td><strong><?= e($pl['ram']) ?></strong></td>
                        <td><strong><?= e($pl['storage']) ?></strong></td>
                        <td>
                            <strong class="text-blue"><?= e($pl['price_usd']) ?></strong>
                            <div class="text-muted" style="font-size:11px;"><?= e($pl['price_vnd']) ?></div>
                        </td>
                        <td class="text-muted"><?= e($pl['desc']) ?></td>
                        <td class="text-right actions-cell">
                            <?php if ($isCurrent): ?>
                                <span class="badge badge-success">Đang sử dụng</span>
                            <?php else: ?>
                                <button type="button" class="btn btn-sm btn-primary"
                                    onclick="openUpgradeModal(this)"
                                    data-plan="<?= e($pl['name']) ?>"
                                    data-cpu="<?= e($pl['cpu']) ?>"
                                    data-ram="<?= e($pl['ram']) ?>"
                                    data-storage="<?= e($pl['storage']) ?>"
                                    data-price="<?= e($pl['price_usd'] . ' (' . $pl['price_vnd'] . ')') ?>">
                                    Nâng cấp (+Trả phí)
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Modal xác nhận yêu cầu nâng cấp trả phí -->
<div class="modal-backdrop" id="modalUpgradePlan">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Xác nhận nâng cấp tài nguyên Database</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalUpgradePlan')">×</button>
        </div>
        <div class="modal-form">
            <p>Bạn đang chọn nâng cấp riêng Database cho <strong><?= e($tenant_name) ?></strong>:</p>
            <table class="data-table">
                <tbody>
                    <tr><td class="text-muted">Database nâng cấp riêng</td><td><code><?= e($db_name) ?></code> (<code><?= e($db_host) ?></code>)</td></tr>
                    <tr><td class="text-muted">Gói mới</td><td><strong id="up_plan_name"></strong></td></tr>
                    <tr><td class="text-muted">Cấu hình mới</td><td><strong id="up_plan_spec"></strong></td></tr>
                    <tr><td class="text-muted">Chi phí thanh toán mới</td><td><strong class="text-amber" id="up_plan_price"></strong></td></tr>
                </tbody>
            </table>
            <p class="text-muted" style="font-size:12px;">
                * Quản trị viên SaaS sẽ thực hiện điều chỉnh tại mục <strong>Compute + storage</strong> trên Microsoft Azure cho riêng server của khách hàng này mà không làm gián đoạn các khách hàng khác.
            </p>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalUpgradePlan')">Hủy</button>
                <button type="button" class="btn btn-primary" onclick="confirmUpgradeRequest()">Xác nhận yêu cầu nâng cấp</button>
            </div>
        </div>
    </div>
</div>

<script>
var selectedUpgradePlan = '';
function openUpgradeModal(btn) {
    selectedUpgradePlan = btn.dataset.plan + ' (' + btn.dataset.cpu + ', ' + btn.dataset.ram + ' RAM, ' + btn.dataset.storage + ' — ' + btn.dataset.price + ')';
    document.getElementById('up_plan_name').textContent = btn.dataset.plan;
    document.getElementById('up_plan_spec').textContent = btn.dataset.cpu + ' | ' + btn.dataset.ram + ' RAM | ' + btn.dataset.storage;
    document.getElementById('up_plan_price').textContent = btn.dataset.price;
    openModal('modalUpgradePlan');
}
function confirmUpgradeRequest() {
    closeModal('modalUpgradePlan');
    var box = document.getElementById('upgradeNotice');
    box.innerHTML = 'Đã ghi nhận yêu cầu nâng cấp riêng cho <strong><?= e($tenant_name) ?></strong> lên <strong>' + selectedUpgradePlan + '</strong>. Vui lòng xác nhận tăng cấu hình tại mục <em>Compute + storage</em> trên Microsoft Azure Portal.';
    box.style.display = 'block';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>
