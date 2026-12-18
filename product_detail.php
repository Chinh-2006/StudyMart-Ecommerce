<?php
require_once __DIR__ . '/config/db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    header('Location: /products.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /products.php');
    exit;
}

$price = getEffectivePrice($product);
$stock = (int) ($product['stock'] ?? 0);

require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-3">
    <a href="/products.php" class="btn btn-link ps-0">&larr; Quay lại danh sách</a>
</div>

<div class="row g-4 bg-white p-4 rounded shadow-sm">
    <div class="col-md-5">
        <img
            src="<?= htmlspecialchars($product['image'] ?: 'https://via.placeholder.com/500x350?text=StudyMart') ?>"
            class="img-fluid rounded border"
            alt="<?= htmlspecialchars($product['name']) ?>"
        >
    </div>
    <div class="col-md-7">
        <h2><?= htmlspecialchars($product['name']) ?></h2>
        <h4 class="text-primary my-3"><?= number_format($price, 0, ',', '.') ?> VND</h4>
        <p class="mb-2">
            <strong>Tình trạng:</strong>
            <span class="<?= $stock > 0 ? 'text-success' : 'text-danger' ?>">
                <?= $stock > 0 ? "Còn hàng ($stock sản phẩm)" : 'Hết hàng' ?>
            </span>
        </p>
        <p class="text-muted mt-3"><?= nl2br(htmlspecialchars($product['description'] ?? 'Chưa có mô tả chi tiết.')) ?></p>

        <form action="/cart/add.php" method="POST" class="mt-4">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button type="submit" class="btn btn-success btn-lg" <?= $stock <= 0 ? 'disabled' : '' ?>>
                Thêm vào giỏ hàng
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>