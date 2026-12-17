        </main>
        <footer class="app-footer">
            <span>© <?= date('Y') ?> Hệ thống SaaS Quản lý Văn phòng phẩm — <?= e($tenant_name) ?></span>
            <span>Nền tảng: Microsoft Azure App Service &amp; MySQL (<?= e($app_version) ?>)</span>
        </footer>
    </div>
</div>

<script>
function openModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.add('open');
}
function closeModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove('open');
}
function openEditProductModal(btn) {
    document.getElementById('edit_id').value = btn.dataset.id;
    document.getElementById('edit_sku').value = btn.dataset.sku;
    document.getElementById('edit_name').value = btn.dataset.name;
    document.getElementById('edit_category_id').value = btn.dataset.category;
    document.getElementById('edit_supplier_id').value = btn.dataset.supplier;
    document.getElementById('edit_unit').value = btn.dataset.unit;
    document.getElementById('edit_import_price').value = btn.dataset.importPrice;
    document.getElementById('edit_sell_price').value = btn.dataset.sellPrice;
    document.getElementById('edit_quantity').value = btn.dataset.quantity;
    document.getElementById('edit_min_stock').value = btn.dataset.minStock;
    openModal('modalEditProduct');
}
window.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-backdrop')) {
        e.target.classList.remove('open');
    }
});
</script>
</body>
</html>
