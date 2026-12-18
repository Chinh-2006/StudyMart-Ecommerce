<?php
require __DIR__.'/includes/auth.php';
$q=strval_input($_GET['q']??'');$q=substr($q,0,150);$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$customer=null;$history=[];
if($id){$st=$pdo->prepare('SELECT id,full_name,email,phone,address,role,created_at FROM users WHERE id=?');$st->execute([$id]);$customer=$st->fetch();if($customer){$st=$pdo->prepare('SELECT id,total,order_status,payment_status,created_at FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 100');$st->execute([$id]);$history=$st->fetchAll();}}
$term='%'.$q.'%';$page=max(1,min(100000,(int)($_GET['page']??1)));
$st=$pdo->prepare('SELECT COUNT(*) FROM users WHERE full_name LIKE ? OR email LIKE ?');$st->execute([$term,$term]);$total=(int)$st->fetchColumn();$pages=max(1,(int)ceil($total/25));$page=min($page,$pages);$offset=($page-1)*25;
$st=$pdo->prepare("SELECT u.id,u.full_name,u.email,u.role,u.created_at,(SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) order_count FROM users u WHERE u.full_name LIKE ? OR u.email LIKE ? ORDER BY u.id DESC LIMIT 25 OFFSET $offset");$st->execute([$term,$term]);$customers=$st->fetchAll();
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Quản lý khách hàng</title><link rel="stylesheet" href="<?= sm_url('assets/admin.css') ?>?v=2"></head><body><?php require __DIR__.'/includes/layout.php';?>
<h1>Quản lý khách hàng</h1>
<?php if($customer):?><div class="box"><h2><?= e($customer['full_name']) ?></h2><p><?= e($customer['email']) ?> · <?= e($customer['role']) ?></p><p><?= e($customer['phone']) ?> · <?= e($customer['address']) ?></p><h3>Đơn hàng</h3><div class="admin-table"><table><tr><th>Mã</th><th>Tổng</th><th>Trạng thái</th><th>Thanh toán</th></tr><?php foreach($history as $o):?><tr><td><a href="orders.php?id=<?= (int)$o['id'] ?>">#<?= (int)$o['id'] ?></a></td><td><?= format_money($o['total']) ?></td><td><?= e(status_text($o['order_status'])) ?></td><td><?= e(status_text($o['payment_status'])) ?></td></tr><?php endforeach;?></table></div><a href="customers.php">← Danh sách khách hàng</a></div><?php endif;?>
<form method="get"><label>Tìm khách hàng </label><input name="q" value="<?= e($q) ?>" placeholder="Họ tên hoặc email"><button>Tìm</button></form><p><?= $total ?> tài khoản</p>
<div class="admin-table"><table><tr><th>ID</th><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Số đơn</th><th>Ngày đăng ký</th><th></th></tr><?php foreach($customers as $c):?><tr><td><?= (int)$c['id'] ?></td><td><?= e($c['full_name']) ?></td><td><?= e($c['email']) ?></td><td><?= e($c['role']) ?></td><td><?= (int)$c['order_count'] ?></td><td><?= e($c['created_at']) ?></td><td><a href="?id=<?= (int)$c['id'] ?>">Chi tiết</a></td></tr><?php endforeach;?></table></div>
<p>Trang <?= $page ?>/<?= $pages ?> <?php if($page>1):?><a href="?q=<?= urlencode($q) ?>&page=<?= $page-1 ?>">← Trước</a><?php endif;?> <?php if($page<$pages):?><a href="?q=<?= urlencode($q) ?>&page=<?= $page+1 ?>">Sau →</a><?php endif;?></p>
</main></body></html>
