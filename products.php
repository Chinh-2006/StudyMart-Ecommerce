<?php
require_once __DIR__ . '/config/db.php';

$categories = [];
try {
    $categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<h2 class="mb-4">Danh sách sản phẩm</h2>

<form id="filter-form" class="row g-2 mb-4 bg-white p-3 rounded shadow-sm">
    <div class="col-md-6">
        <input type="text" id="search-input" name="q" class="form-control" placeholder="Tìm bút, vở, thước, sổ tay...">
    </div>
    <div class="col-md-4">
        <select id="category-select" name="category_id" class="form-select">
            <option value="">-- Tất cả danh mục --</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">Lọc</button>
    </div>
</form>

<div id="product-list" class="row g-4"></div>

<script>
const searchInput = document.getElementById('search-input');
const categorySelect = document.getElementById('category-select');
const filterForm = document.getElementById('filter-form');
const productList = document.getElementById('product-list');

function formatVND(num) {
    return Number(num || 0).toLocaleString('vi-VN') + ' VND';
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
}

async function loadProducts() {
    const params = new URLSearchParams({
        q: searchInput.value.trim(),
        category_id: categorySelect.value
    });
    productList.innerHTML = '<div class="col-12 text-muted">Đang tải sản phẩm...</div>';

    try {
        const res = await fetch('/api_products.php?' + params.toString());
        const data = await res.json();
        const list = data.products || [];

        if (list.length === 0) {
            productList.innerHTML = '<div class="col-12"><div class="alert alert-warning">Không tìm thấy sản phẩm phù hợp.</div></div>';
            return;
        }

        productList.innerHTML = list.map(p => `
            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                <div class="card h-100 shadow-sm product-card">
                    <img src="${escapeHtml(p.image)}" class="card-img-top" alt="${escapeHtml(p.name)}">
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title">${escapeHtml(p.name)}</h6>
                        <p class="fw-bold text-primary mb-1">${formatVND(p.price)}</p>
                        <p class="small mb-3 ${p.stock > 0 ? 'text-success' : 'text-danger'}">
                            ${p.stock > 0 ? `Còn hàng (${p.stock})` : 'Hết hàng'}
                        </p>
                        <div class="mt-auto d-flex gap-2">
                            <a href="/product_detail.php?id=${p.id}" class="btn btn-outline-secondary btn-sm w-50">Chi tiết</a>
                            <form action="/cart/add.php" method="POST" class="w-50">
                                <input type="hidden" name="product_id" value="${p.id}">
                                <button type="submit" class="btn btn-success btn-sm w-100" ${p.stock <= 0 ? 'disabled' : ''}>+ Giỏ</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    } catch (err) {
        productList.innerHTML = '<div class="col-12"><div class="alert alert-danger">Lỗi tải danh sách sản phẩm.</div></div>';
    }
}

filterForm.addEventListener('submit', e => { e.preventDefault(); loadProducts(); });
categorySelect.addEventListener('change', loadProducts);
searchInput.addEventListener('input', loadProducts);
loadProducts();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>