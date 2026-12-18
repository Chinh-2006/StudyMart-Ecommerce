<?php
require_once __DIR__ . '/config/db.php';

$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC LIMIT 8");
$featuredProducts = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 p-md-5 mb-4 bg-white rounded-3 shadow-sm">
    <h1 class="display-6 fw-bold">StudyMart</h1>
    <p class="lead text-muted mb-3">
        Văn phòng phẩm và dụng cụ học tập cho học sinh, sinh viên, phụ huynh và dân văn phòng.
        Thành viên đăng nhập được hưởng mức giá ưu đãi riêng.
    </p>
    <a href="/products.php" class="btn btn-primary">Xem tất cả sản phẩm</a>
</div>

<h3 class="mb-3">Sản phẩm nổi bật</h3>
<?php if (empty($featuredProducts)): ?>
    <div class="alert alert-info">Chưa có sản phẩm nào để hiển thị.</div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($featuredProducts as $product): ?>
            <?php
            $price = getEffectivePrice($product);
            $stock = (int) ($product['stock'] ?? 0);
            ?>
            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                <div class="card h-100 shadow-sm product-card">
                    <img
                        src="<?= htmlspecialchars($product['image'] ?: 'https://via.placeholder.com/400x250?text=StudyMart') ?>"
                        class="card-img-top"
                        alt="<?= htmlspecialchars($product['name']) ?>"
                    >
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title"><?= htmlspecialchars($product['name']) ?></h6>
                        <p class="fw-bold text-primary mb-1">
                            <?= number_format($price, 0, ',', '.') ?> VND
                        </p>
                        <p class="small mb-3 <?= $stock > 0 ? 'text-success' : 'text-danger' ?>">
                            <?= $stock > 0 ? "Còn hàng ($stock)" : 'Hết hàng' ?>
                        </p>
                        <div class="mt-auto d-flex gap-2">
                            <a href="/product_detail.php?id=<?= (int) $product['id'] ?>" class="btn btn-outline-secondary btn-sm w-50">
                                Chi tiết
                            </a>
                            <form action="/cart/add.php" method="POST" class="w-50">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <button type="submit" class="btn btn-success btn-sm w-100" <?= $stock <= 0 ? 'disabled' : '' ?>>
                                    + Giỏ
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>