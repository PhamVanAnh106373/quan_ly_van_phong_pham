<div class="two-col-grid">
    <section class="card">
        <div class="card-header">
            <h3>Lập phiếu Nhập / Xuất kho</h3>
        </div>
        <form method="POST" class="stack-form">
            <input type="hidden" name="action" value="create_transaction">
            <div class="form-group">
                <label>Loại giao dịch</label>
                <select name="type" required>
                    <option value="import">Nhập kho (Tăng tồn kho)</option>
                    <option value="export">Xuất kho / Cấp phát (Giảm tồn kho)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Chọn văn phòng phẩm</label>
                <select name="product_id" required>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= $p['id'] ?>">
                            [<?= e($p['sku']) ?>] <?= e($p['name']) ?> (Tồn: <?= (int)$p['quantity'] ?> <?= e($p['unit']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Số lượng</label>
                <input type="number" name="quantity" min="1" value="10" required>
            </div>
            <div class="form-group">
                <label>Ghi chú / Phòng ban nhận</label>
                <input type="text" name="note" placeholder="VD: Nhập từ Thiên Long / Cấp cho Phòng Kế toán" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Xác nhận lập phiếu</button>
        </form>
    </section>

    <section class="card">
        <div class="card-header">
            <h3>Lịch sử phiếu Nhập / Xuất</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Loại</th>
                        <th>Sản phẩm</th>
                        <th>SL</th>
                        <th>Người lập</th>
                        <th>Ghi chú</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tr): ?>
                        <tr>
                            <td><strong><?= e($tr['code']) ?></strong></td>
                            <td>
                                <?php if ($tr['type'] === 'import'): ?>
                                    <span class="badge badge-success">Nhập</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Xuất</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($tr['product_name']) ?></td>
                            <td><strong><?= $tr['type'] === 'import' ? '+' : '-' ?><?= (int)$tr['quantity'] ?></strong></td>
                            <td><?= e($tr['staff_name']) ?></td>
                            <td><?= e($tr['note'] ?? '') ?></td>
                            <td class="text-muted"><?= e(substr($tr['created_at'] ?? '', 0, 16)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
