<?php
require_once __DIR__.'/../config/db.php';require_member();
$uid=(int)$_SESSION['user']['id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 $id=filter_input(INPUT_POST,'product_id',FILTER_VALIDATE_INT);
 $action=strval_input($_POST['action']??'');
 if(!$id || !in_array($action,['add','remove'],true)){http_response_code(400);exit('Yêu cầu không hợp lệ.');}
 if($action==='add'){$pdo->prepare('INSERT IGNORE INTO favorites(user_id,product_id) SELECT ?,id FROM products WHERE id=?')->execute([$uid,$id]);}
 else{$pdo->prepare('DELETE FROM favorites WHERE user_id=? AND product_id=?')->execute([$uid,$id]);}
 redirect_to(($_POST['source']??'')==='detail'?'product_detail.php?id='.$id:'account/favorites.php');
}
$stmt=$pdo->prepare('SELECT p.* FROM favorites f JOIN products p ON p.id=f.product_id WHERE f.user_id=? ORDER BY f.created_at DESC');$stmt->execute([$uid]);$products=$stmt->fetchAll();
require __DIR__.'/../includes/header.php';
?>
<h1>Sản phẩm yêu thích</h1>
<?php if(!$products):?><div class="alert alert-info">Chưa lưu sản phẩm nào. Hãy mở một sản phẩm và bấm Yêu thích.</div><a class="btn btn-primary" href="<?= sm_url('products.php') ?>">Khám phá sản phẩm</a>
<?php else:?><div class="product-grid"><?php foreach($products as $p):?><article class="product-card"><a class="product-photo" href="<?= sm_url('product_detail.php?id='.(int)$p['id']) ?>"><img src="<?= e(sm_image($p['image'])) ?>" alt="<?= e($p['name']) ?>"></a><div class="product-info"><a class="product-name" href="<?= sm_url('product_detail.php?id='.(int)$p['id']) ?>"><?= e($p['name']) ?></a><div class="price-row"><strong><?= format_money(getEffectivePrice($p)) ?></strong></div><form class="mt-3" method="post"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-outline-secondary btn-sm" name="action" value="remove">Bỏ yêu thích</button></form></div></article><?php endforeach;?></div><?php endif;?>
<?php require __DIR__.'/../includes/footer.php';?>
