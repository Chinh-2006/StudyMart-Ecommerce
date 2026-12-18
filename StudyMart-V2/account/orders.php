<?php
require_once __DIR__.'/../config/db.php';require_member();
$uid=(int)$_SESSION['user']['id'];$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$order=null;$items=[];
if($id){$stmt=$pdo->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');$stmt->execute([$id,$uid]);$order=$stmt->fetch();if(!$order){http_response_code(404);exit('Không tìm thấy đơn hàng.');}
$s=$pdo->prepare('SELECT oi.*,p.name,p.image FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');$s->execute([$id]);$items=$s->fetchAll();}
$s=$pdo->prepare('SELECT id,total,order_status,payment_status,created_at FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 100');$s->execute([$uid]);$orders=$s->fetchAll();
require __DIR__.'/../includes/header.php';
?>
<div class="breadcrumb"><a href="<?= sm_url('account/profile.php') ?>">Tài khoản</a> / Đơn hàng</div>
<h1><?= $order?'Đơn hàng #'.(int)$id:'Lịch sử mua hàng' ?></h1>
<?php if($order): ?>
<a class="btn btn-outline-primary mb-3" href="<?= sm_url('account/orders.php') ?>">← Tất cả đơn hàng</a>
<div class="card card-body mb-3"><h3><?= e(status_text($order['order_status'])) ?> · <?= e(status_text($order['payment_status'])) ?></h3>
<?php $steps=['pending','confirmed','shipping','completed'];$idx=array_search($order['order_status'],$steps,true);?>
<?php if($order['order_status']==='cancelled'):?><div class="alert alert-warning">Đơn hàng đã hủy.</div><?php else:?><div class="order-progress"><?php foreach($steps as $i=>$step):?><div class="<?= $idx!==false&&$i<=$idx?'reached':'' ?>"><b><?= $i+1 ?></b><?= e(status_text($step)) ?></div><?php endforeach;?></div><?php endif;?>
<p><strong>Người nhận:</strong> <?= e($order['customer_name']) ?> · <?= e($order['phone']) ?></p><p><?= e($order['address']) ?></p>
<p><strong>Ngày đặt:</strong> <?= e($order['created_at']) ?></p>
<?php if($order['payment_method']==='bank'&&$order['payment_status']==='unpaid'&&$order['order_status']!=='cancelled'):?>
<a class="btn btn-outline-primary" href="<?= sm_url('cart/order_success.php?order_id='.(int)$id) ?>">Xem thông tin QR mô phỏng</a><?php endif;?>
</div><div class="table-responsive card"><table class="table"><thead><tr><th>Sản phẩm</th><th>Số lượng</th><th>Giá lúc mua</th><th>Thành tiền</th></tr></thead><tbody>
<?php foreach($items as $item):?><tr><td><a href="<?= sm_url('product_detail.php?id='.(int)$item['product_id']) ?>"><?= e($item['name']??'Sản phẩm') ?></a></td><td><?= (int)$item['quantity'] ?></td><td><?= format_money($item['price']) ?></td><td><?= format_money($item['subtotal']) ?></td></tr><?php endforeach;?>
</tbody></table></div><div class="card card-body mt-3 text-end"><p>Tạm tính: <?= format_money($order['subtotal']) ?></p><p>Vận chuyển: <?= format_money($order['shipping_fee']) ?> · Giảm giá: <?= format_money($order['discount']) ?></p><h3>Tổng: <?= format_money($order['total']) ?></h3></div>
<?php elseif(!$orders):?><div class="alert alert-info">Chưa có đơn hàng nào.</div><a class="btn btn-primary" href="<?= sm_url('products.php') ?>">Mua sắm ngay</a>
<?php else: ?><div class="table-responsive card"><table class="table"><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Đơn hàng</th><th>Thanh toán</th><th></th></tr></thead><tbody><?php foreach($orders as $o):?><tr><td>#<?= (int)$o['id'] ?></td><td><?= e($o['created_at']) ?></td><td><?= format_money($o['total']) ?></td><td><?= e(status_text($o['order_status'])) ?></td><td><?= e(status_text($o['payment_status'])) ?></td><td><a class="btn btn-outline-primary btn-sm" href="?id=<?= (int)$o['id'] ?>">Chi tiết</a></td></tr><?php endforeach;?></tbody></table></div><?php endif;?>
<?php require __DIR__.'/../includes/footer.php';?>
