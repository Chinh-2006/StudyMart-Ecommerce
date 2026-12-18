<?php
require_once __DIR__ . '/config/db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    header('Location: ' . sm_url('products.php'));
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: ' . sm_url('products.php'));
    exit;
}

$price = getEffectivePrice($product);
$stock = (int) ($product['stock'] ?? 0);

$uid=(int)($_SESSION['user']['id']??0);
$favorite=false;$canReview=false;$reviewError='';
if($uid){
 $st=$pdo->prepare('SELECT 1 FROM favorites WHERE user_id=? AND product_id=?');$st->execute([$uid,$id]);$favorite=(bool)$st->fetchColumn();
 $st=$pdo->prepare("SELECT 1 FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.user_id=? AND oi.product_id=? AND o.order_status='completed' LIMIT 1");$st->execute([$uid,$id]);$canReview=(bool)$st->fetchColumn();
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!$canReview){http_response_code(403);exit('Chỉ khách đã hoàn thành đơn mua sản phẩm này mới được đánh giá.');}
 $rating=filter_input(INPUT_POST,'rating',FILTER_VALIDATE_INT);$comment=strval_input($_POST['comment']??'');
 if(!$rating||$rating<1||$rating>5||!$comment||text_length($comment)>1000) $reviewError='Đánh giá không hợp lệ.';
 else {$pdo->prepare('INSERT INTO reviews(user_id,product_id,rating,comment) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),comment=VALUES(comment),created_at=CURRENT_TIMESTAMP')->execute([$uid,$id,$rating,$comment]);redirect_to('product_detail.php?id='.$id.'#reviews');}
}
$st=$pdo->prepare('SELECT r.rating,r.comment,r.created_at,u.full_name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC LIMIT 50');$st->execute([$id]);$reviews=$st->fetchAll();
$st=$pdo->prepare('SELECT COUNT(*) n, AVG(rating) avg FROM reviews WHERE product_id=?');$st->execute([$id]);$summary=$st->fetch();
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-3">
    <a href="<?= sm_url('products.php') ?>" class="btn btn-link ps-0">&larr; Quay lại danh sách</a>
</div>

<div class="row g-4 bg-white p-4 rounded shadow-sm">
    <div class="col-md-5">
        <img
            src="<?= htmlspecialchars(sm_image($product['image'] ?? '')) ?>"
            class="img-fluid rounded border" onerror="this.onerror=null;this.src='<?= sm_url('assets/product-placeholder.png') ?>'"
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

        <form action="<?= sm_url('cart/add.php') ?>" method="POST" class="mt-4"><?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button type="submit" class="btn btn-success btn-lg" <?= $stock <= 0 ? 'disabled' : '' ?>>
                Thêm vào giỏ hàng
            </button>
        </form>
        <?php if($uid): ?><form class="mt-3" method="post" action="<?= sm_url('account/favorites.php') ?>"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$id ?>"><input type="hidden" name="source" value="detail"><button class="btn btn-outline-primary" name="action" value="<?= $favorite?'remove':'add' ?>"><?= $favorite?'♥ Bỏ yêu thích':'♡ Yêu thích' ?></button></form><?php else: ?><p class="mt-3"><a href="<?= sm_url('auth/login.php') ?>">Đăng nhập để lưu sản phẩm yêu thích</a></p><?php endif;?>
    </div>
</div>
<section class="card card-body mt-4" id="reviews"><h2>Đánh giá sản phẩm</h2>
<p class="text-muted"><?= (int)$summary['n'] ?> đánh giá <?= $summary['n']?'· '.number_format((float)$summary['avg'],1).'/5 ★':'' ?></p>
<?php if($reviewError):?><div class="alert alert-danger"><?= e($reviewError) ?></div><?php endif;?>
<?php if($canReview):?><form method="post" class="mb-4"><?= csrf_field() ?><label class="form-label" for="rating">Mức độ hài lòng</label><select id="rating" class="form-select mb-3" name="rating"><?php for($i=5;$i>=1;$i--):?><option value="<?= $i ?>"><?= $i ?> sao</option><?php endfor;?></select><label class="form-label">Nhận xét</label><textarea class="form-control mb-3" name="comment" maxlength="1000" required></textarea><button class="btn btn-primary">Gửi / cập nhật đánh giá</button></form><?php else:?><p class="small text-muted">Khách hàng đã hoàn thành đơn mua sản phẩm này có thể gửi đánh giá.</p><?php endif;?>
<?php foreach($reviews as $r):?><div class="review-row"><strong><?= e($r['full_name']) ?></strong> <span class="rating-stars"><?= str_repeat('★',(int)$r['rating']) ?></span><p><?= e($r['comment']) ?></p><small class="text-muted"><?= e($r['created_at']) ?></small></div><?php endforeach;?>
<?php if(!$reviews):?><p>Chưa có nhận xét.</p><?php endif;?></section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>