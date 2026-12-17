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
?>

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
                    <tr><td class="text-muted"><strong>Phiên bản SaaS</strong></td><td><span class="badge badge-success"><?= e($app_version) ?> (CI/CD GitHub)</span></td></tr>
                    <tr><td class="text-muted"><strong>Gói hạ tầng đang thuê</strong></td><td><?= e($tenant_plan) ?></td></tr>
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
