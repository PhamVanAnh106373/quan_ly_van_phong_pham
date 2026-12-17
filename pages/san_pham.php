<?php
$keyword = trim($_GET['q'] ?? '');
$cat_filter = (int)($_GET['cat'] ?? 0);

$cat_map = [];
foreach ($categories as $c) { $cat_map[$c['id']] = $c['name']; }
$sup_map = [];
foreach ($suppliers as $s) { $sup_map[$s['id']] = $s['name']; }

$filtered_products = array_filter($products, function($p) use ($keyword, $cat_filter) {
    $match_kw = $keyword === '' ||
        stripos($p['name'], $keyword) !== false ||
        stripos($p['sku'], $keyword) !== false;
    $match_cat = $cat_filter === 0 || (int)$p['category_id'] === $cat_filter;
    return $match_kw && $match_cat;
});
?>

<section class="card">
    <div class="toolbar">
        <form method="GET" class="filter-form">
            <input type="hidden" name="page" value="san_pham">
            <input type="text" name="q" value="<?= e($keyword) ?>" placeholder="Tìm theo tên hoặc mã SKU..." class="input-search">
            <select name="cat" class="input-select">
                <option value="0">-- Tất cả danh mục --</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $cat_filter === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary">Lọc</button>
        </form>
        <button type="button" class="btn btn-primary" onclick="openModal('modalAddProduct')">+ Thêm văn phòng phẩm</button>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mã SKU</th>
                    <th>Tên văn phòng phẩm</th>
                    <th>Danh mục</th>
                    <th>Nhà cung cấp</th>
                    <th>ĐVT</th>
                    <th>Giá nhập</th>
                    <th>Giá bán</th>
                    <th>Tồn kho</th>
                    <th>Trạng thái</th>
                    <th class="text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filtered_products)): ?>
                    <tr><td colspan="10" class="empty-cell">Không tìm thấy sản phẩm văn phòng phẩm phù hợp.</td></tr>
                <?php else: ?>
                    <?php foreach ($filtered_products as $p): ?>
                        <tr>
                            <td><strong><?= e($p['sku']) ?></strong></td>
                            <td><?= e($p['name']) ?></td>
                            <td><?= e($cat_map[$p['category_id']] ?? 'Khác') ?></td>
                            <td><?= e($sup_map[$p['supplier_id']] ?? '—') ?></td>
                            <td><?= e($p['unit']) ?></td>
                            <td><?= vnd($p['import_price']) ?></td>
                            <td><strong><?= vnd($p['sell_price']) ?></strong></td>
                            <td><strong><?= (int)$p['quantity'] ?></strong></td>
                            <td>
                                <?php if ((int)$p['quantity'] === 0): ?>
                                    <span class="badge badge-danger">Hết hàng</span>
                                <?php elseif ((int)$p['quantity'] <= (int)$p['min_stock']): ?>
                                    <span class="badge badge-warning">Sắp hết</span>
                                <?php else: ?>
                                    <span class="badge badge-success">Còn hàng</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right actions-cell">
                                <button type="button" class="btn btn-sm btn-outline"
                                    onclick="openEditProductModal(this)"
                                    data-id="<?= $p['id'] ?>"
                                    data-sku="<?= e($p['sku']) ?>"
                                    data-name="<?= e($p['name']) ?>"
                                    data-category="<?= $p['category_id'] ?>"
                                    data-supplier="<?= $p['supplier_id'] ?>"
                                    data-unit="<?= e($p['unit']) ?>"
                                    data-import-price="<?= $p['import_price'] ?>"
                                    data-sell-price="<?= $p['sell_price'] ?>"
                                    data-quantity="<?= $p['quantity'] ?>"
                                    data-min-stock="<?= $p['min_stock'] ?>">Sửa</button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Xóa sản phẩm <?= e($p['name']) ?>?');">
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger-outline">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Modal Thêm sản phẩm -->
<div class="modal-backdrop" id="modalAddProduct">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Thêm văn phòng phẩm mới</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalAddProduct')">×</button>
        </div>
        <form method="POST" class="modal-form">
            <input type="hidden" name="action" value="add_product">
            <div class="form-row">
                <div class="form-group">
                    <label>Mã SKU *</label>
                    <input type="text" name="sku" placeholder="VD: VPP-011" required>
                </div>
                <div class="form-group">
                    <label>Đơn vị tính *</label>
                    <input type="text" name="unit" placeholder="Cây, Ram, Hộp..." required>
                </div>
            </div>
            <div class="form-group">
                <label>Tên văn phòng phẩm *</label>
                <input type="text" name="name" placeholder="VD: Bút gel Thiên Long GEL-08" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Danh mục</label>
                    <select name="category_id" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nhà cung cấp</label>
                    <select name="supplier_id">
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Giá nhập (VNĐ)</label>
                    <input type="number" name="import_price" min="0" value="10000" required>
                </div>
                <div class="form-group">
                    <label>Giá bán (VNĐ)</label>
                    <input type="number" name="sell_price" min="0" value="15000" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Số lượng tồn ban đầu</label>
                    <input type="number" name="quantity" min="0" value="50" required>
                </div>
                <div class="form-group">
                    <label>Định mức cảnh báo</label>
                    <input type="number" name="min_stock" min="0" value="15" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalAddProduct')">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu sản phẩm</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Sửa sản phẩm -->
<div class="modal-backdrop" id="modalEditProduct">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Cập nhật văn phòng phẩm</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalEditProduct')">×</button>
        </div>
        <form method="POST" class="modal-form">
            <input type="hidden" name="action" value="edit_product">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-row">
                <div class="form-group">
                    <label>Mã SKU *</label>
                    <input type="text" name="sku" id="edit_sku" required>
                </div>
                <div class="form-group">
                    <label>Đơn vị tính *</label>
                    <input type="text" name="unit" id="edit_unit" required>
                </div>
            </div>
            <div class="form-group">
                <label>Tên văn phòng phẩm *</label>
                <input type="text" name="name" id="edit_name" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Danh mục</label>
                    <select name="category_id" id="edit_category_id" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Nhà cung cấp</label>
                    <select name="supplier_id" id="edit_supplier_id">
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Giá nhập (VNĐ)</label>
                    <input type="number" name="import_price" id="edit_import_price" min="0" required>
                </div>
                <div class="form-group">
                    <label>Giá bán (VNĐ)</label>
                    <input type="number" name="sell_price" id="edit_sell_price" min="0" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Số lượng tồn</label>
                    <input type="number" name="quantity" id="edit_quantity" min="0" required>
                </div>
                <div class="form-group">
                    <label>Định mức cảnh báo</label>
                    <input type="number" name="min_stock" id="edit_min_stock" min="0" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditProduct')">Hủy</button>
                <button type="submit" class="btn btn-primary">Cập nhật</button>
            </div>
        </form>
    </div>
</div>
