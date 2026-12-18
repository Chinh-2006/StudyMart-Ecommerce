<?php
require_once __DIR__ . '/config/db.php';
$featuredProducts = $pdo->query("SELECT * FROM products ORDER BY id DESC LIMIT 8")->fetchAll();
$categories = $pdo->query("SELECT id,name FROM categories ORDER BY id LIMIT 8")->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<section class="hero">
<div class="hero-copy">
<div class="hero-kicker">ĐỒ DÙNG HỌC TẬP & VĂN PHÒNG PHẨM</div>
<h1>Góc học tập<br>theo <em>cách của bạn.</em></h1>
<p>Từ một chiếc bút yêu thích đến cuốn sổ cho những ý tưởng mới. Khám phá những món đồ đồng hành cùng bạn mỗi ngày.</p>
<a class="btn btn-primary hero-button" href="<?= sm_url('products.php') ?>">Khám phá sản phẩm <span>↗</span></a>
<?php if (empty($_SESSION['user'])): ?><a class="member-link" href="<?= sm_url('auth/register.php') ?>">Đăng ký để nhận giá thành viên →</a><?php endif; ?>
</div>
<div class="hero-visual"><img src="<?= sm_url('assets/hero-stationery.jpg') ?>" alt="Sổ tay và dụng cụ học tập trên bàn"></div>
</section>
<section class="categories-section">
<div class="section-heading"><h2>Mua theo danh mục</h2><a href="<?= sm_url('products.php') ?>">Tất cả sản phẩm →</a></div>
<div class="category-grid">
<?php foreach ($categories as $i=>$cat): ?>
<a class="category-tile tone-<?= $i%4 ?>" href="<?= sm_url('products.php?category_id=' . (int)$cat['id']) ?>"><span class="category-symbol"><?= ['✎','▤','⌗','✦'][$i%4] ?></span><strong><?= htmlspecialchars($cat['name']) ?></strong><span class="tile-arrow">↗</span></a>
<?php endforeach; ?>
</div>
</section>
<section class="featured-section">
<div class="section-heading"><h2>Sản phẩm nổi bật</h2><a href="<?= sm_url('products.php') ?>">Xem tất cả →</a></div>
<?php if (!$featuredProducts): ?><div class="alert alert-info">Chưa có sản phẩm.</div><?php else: ?>
<div class="product-grid">
<?php foreach ($featuredProducts as $product): $price=getEffectivePrice($product); $stock=(int)($product['stock']??0); ?>
<article class="product-card">
<a class="product-photo" href="<?= sm_url('product_detail.php?id='.(int)$product['id']) ?>"><img src="<?= htmlspecialchars(sm_image($product['image']??'')) ?>" alt="<?= htmlspecialchars($product['name']) ?>" onerror="this.onerror=null;this.src='<?= sm_url('assets/product-placeholder.png') ?>'"></a>
<div class="product-info"><span class="stock <?= $stock>0?'in-stock':'out-stock' ?>"><?= $stock>0?'Còn hàng':'Hết hàng' ?></span>
<a class="product-name" href="<?= sm_url('product_detail.php?id='.(int)$product['id']) ?>"><?= htmlspecialchars($product['name']) ?></a>
<div class="price-row"><strong><?= number_format($price,0,',','.') ?>₫</strong><form action="<?= sm_url('cart/add.php') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>"><button aria-label="Thêm vào giỏ" title="Thêm vào giỏ" class="add-button" <?= $stock<=0?'disabled':'' ?>>+</button></form></div></div>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
