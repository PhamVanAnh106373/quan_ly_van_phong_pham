<?php
$total_skus = count($products);
$total_qty = 0;
$low_stock_items = [];
$total_value = 0;
$category_stats = [];

foreach ($categories as $cat) {
    $category_stats[$cat['id']] = ['name' => $cat['name'], 'count' => 0, 'qty' => 0];
}

foreach ($products as $p) {
    $total_qty += (int)$p['quantity'];
    $total_value += ((int)$p['quantity'] * (float)$p['import_price']);
    if ((int)$p['quantity'] <= (int)$p['min_stock']) {
        $low_stock_items[] = $p;
    }
    if (isset($category_stats[$p['category_id']])) {
        $category_stats[$p['category_id']]['count']++;
        $category_stats[$p['category_id']]['qty'] += (int)$p['quantity'];
    }
}
$used_pct = $db_quota_mb > 0 ? min(100, round(($db_usage['used_mb'] / $db_quota_mb) * 100, 4)) : 0;
?>

<section class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Tổng mã văn phòng phẩm</div>
        <div class="kpi-value"><?= $total_skus ?></div>
        <div class="kpi-meta text-blue">Đang kinh doanh &amp; lưu kho</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Tổng số lượng tồn kho</div>
        <div class="kpi-value"><?= number_format($total_qty) ?></div>
        <div class="kpi-meta text-green">Đơn vị sản phẩm hiện có</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Cảnh báo sắp hết / Hết hàng</div>
        <div class="kpi-value text-amber"><?= count($low_stock_items) ?></div>
        <div class="kpi-meta text-amber">Cần lập phiếu nhập bổ sung</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Dung lượng Database đang dùng</div>
        <div class="kpi-value text-blue"><?= number_format($db_usage['used_mb'], 3) ?> MB</div>
        <div class="kpi-meta">Hạn mức gói: <?= number_format($db_quota_mb, 0) ?> MB (<?= $used_pct ?>%)</div>
    </div>
</section>

<div class="dashboard-grid">
    <section class="card">
        <div class="card-header">
            <h3>Cảnh báo tồn kho thấp</h3>
            <a href="ql_van_phong_pham.php?page=nhap_xuat" class="btn btn-sm btn-primary">+ Nhập kho ngay</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã SKU</th>
                        <th>Tên văn phòng phẩm</th>
                        <th>Tồn hiện tại</th>
                        <th>Định mức</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($low_stock_items)): ?>
                        <tr><td colspan="5" class="empty-cell">Tất cả sản phẩm đều đủ tồn kho an toàn.</td></tr>
                    <?php else: ?>
                        <?php foreach ($low_stock_items as $item): ?>
                            <tr>
                                <td><strong><?= e($item['sku']) ?></strong></td>
                                <td><?= e($item['name']) ?></td>
                                <td><strong><?= (int)$item['quantity'] ?></strong> <?= e($item['unit']) ?></td>
                                <td><?= (int)$item['min_stock'] ?> <?= e($item['unit']) ?></td>
                                <td>
                                    <?php if ((int)$item['quantity'] === 0): ?>
                                        <span class="badge badge-danger">Hết hàng</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Sắp hết</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <h3>Phân bổ theo danh mục</h3>
        </div>
        <div class="category-bars">
            <?php foreach ($category_stats as $st):
                $pct = $total_qty > 0 ? round(($st['qty'] / $total_qty) * 100) : 0;
            ?>
                <div class="cat-bar-item">
                    <div class="cat-bar-top">
                        <span><?= e($st['name']) ?> (<?= $st['count'] ?> mã)</span>
                        <strong><?= number_format($st['qty']) ?> sp (<?= $pct ?>%)</strong>
                    </div>
                    <div class="progress-track">
                        <div class="progress-fill" style="width: <?= max($pct, 4) ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<section class="card mt-20">
    <div class="card-header">
        <h3>Hoạt động Nhập / Xuất gần đây</h3>
        <a href="ql_van_phong_pham.php?page=nhap_xuat" class="link-more">Xem tất cả →</a>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã phiếu</th>
                    <th>Loại phiếu</th>
                    <th>Sản phẩm</th>
                    <th>Số lượng</th>
                    <th>Người thực hiện</th>
                    <th>Ghi chú</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($transactions, 0, 5) as $tr): ?>
                    <tr>
                        <td><strong><?= e($tr['code']) ?></strong></td>
                        <td>
                            <?php if ($tr['type'] === 'import'): ?>
                                <span class="badge badge-success">Nhập kho</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Xuất kho</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($tr['product_name']) ?></td>
                        <td><strong><?= $tr['type'] === 'import' ? '+' : '-' ?><?= (int)$tr['quantity'] ?></strong></td>
                        <td><?= e($tr['staff_name']) ?></td>
                        <td><?= e($tr['note'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
