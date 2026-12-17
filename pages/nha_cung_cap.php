<section class="card">
    <div class="card-header">
        <h3>Danh sách Nhà cung cấp văn phòng phẩm</h3>
        <button type="button" class="btn btn-primary" onclick="openModal('modalAddSupplier')">+ Thêm nhà cung cấp</button>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên nhà cung cấp</th>
                    <th>Điện thoại</th>
                    <th>Email</th>
                    <th>Địa chỉ</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($suppliers as $s): ?>
                    <tr>
                        <td>#<?= (int)$s['id'] ?></td>
                        <td><strong><?= e($s['name']) ?></strong></td>
                        <td><?= e($s['phone']) ?></td>
                        <td><?= e($s['email'] ?? '') ?></td>
                        <td><?= e($s['address'] ?? '') ?></td>
                        <td><span class="badge badge-success"><?= e($s['status'] ?? 'Đang hợp tác') ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal-backdrop" id="modalAddSupplier">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Thêm Nhà cung cấp mới</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalAddSupplier')">×</button>
        </div>
        <form method="POST" class="modal-form">
            <input type="hidden" name="action" value="add_supplier">
            <div class="form-group">
                <label>Tên nhà cung cấp *</label>
                <input type="text" name="name" placeholder="VD: Văn phòng phẩm Campus Việt Nam" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Số điện thoại *</label>
                    <input type="text" name="phone" placeholder="024 xxxx xxxx" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="contact@company.vn">
                </div>
            </div>
            <div class="form-group">
                <label>Địa chỉ</label>
                <input type="text" name="address" placeholder="Số nhà, Quận/Huyện, Tỉnh/TP">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalAddSupplier')">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu nhà cung cấp</button>
            </div>
        </form>
    </div>
</div>
