<?php
require_once __DIR__.'/../config/db.php';
require_member();
$u=$_SESSION['user'];$error='';$success=isset($_GET['saved']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=strval_input($_POST['action']??'');
    if ($action==='profile') {
        $name=strval_input($_POST['full_name']??'');$phone=strval_input($_POST['phone']??'');$address=strval_input($_POST['address']??'');
        if (!$name||text_length($name)>100||($phone!==''&&!preg_match('/^[0-9+ ()-]{7,30}$/',$phone))||text_length($address)>255) $error='Thông tin không hợp lệ.';
        else {
            $stmt=$pdo->prepare('UPDATE users SET full_name=?,phone=?,address=? WHERE id=?');$stmt->execute([$name,$phone,$address,$u['id']]);
            refresh_user($pdo);redirect_to('account/profile.php?saved=1');
        }
    } elseif ($action==='password') {
        $old=is_string($_POST['old_password']??null)?$_POST['old_password']:'';
        $new=is_string($_POST['new_password']??null)?$_POST['new_password']:'';
        $confirm=is_string($_POST['confirm_password']??null)?$_POST['confirm_password']:'';
        if (strlen($new)<8||strlen($new)>72||$new!==$confirm) $error='Mật khẩu mới phải từ 8–72 byte và trùng xác nhận.';
        else {
            $stmt=$pdo->prepare('SELECT password FROM users WHERE id=?');$stmt->execute([$u['id']]);
            if (!password_verify($old,(string)$stmt->fetchColumn())) $error='Mật khẩu hiện tại không đúng.';
            else {
                $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$u['id']]);
                session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));redirect_to('account/profile.php?saved=1');
            }
        }
    }
}
require __DIR__.'/../includes/header.php';
?>
<div class="breadcrumb"><a href="<?= sm_url('index.php') ?>">Trang chủ</a> / Tài khoản</div>
<h1>Tài khoản của tôi</h1>
<?php if($error):?><div class="alert alert-danger"><?= e($error) ?></div><?php elseif($success):?><div class="alert alert-success">Cập nhật thành công.</div><?php endif;?>
<div class="account-grid">
<section class="card card-body"><h2>Thông tin cá nhân</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
<label class="form-label">Email</label><input class="form-control mb-3" type="email" value="<?= e($u['email']) ?>" disabled>
<label class="form-label">Họ và tên</label><input class="form-control mb-3" name="full_name" maxlength="100" value="<?= e($u['full_name']) ?>" required>
<label class="form-label">Số điện thoại</label><input class="form-control mb-3" name="phone" maxlength="30" value="<?= e($u['phone']) ?>">
<label class="form-label">Địa chỉ giao hàng</label><textarea class="form-control mb-3" name="address" maxlength="255" rows="3"><?= e($u['address']) ?></textarea>
<button class="btn btn-primary">Lưu thông tin</button></form></section>
<section class="card card-body"><h2>Đổi mật khẩu</h2><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
<label class="form-label">Mật khẩu hiện tại</label><input class="form-control mb-3" type="password" name="old_password" autocomplete="current-password" required>
<label class="form-label">Mật khẩu mới (ít nhất 8 ký tự)</label><input class="form-control mb-3" type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="72" required>
<label class="form-label">Xác nhận mật khẩu</label><input class="form-control mb-3" type="password" name="confirm_password" autocomplete="new-password" minlength="8" required>
<button class="btn btn-primary">Đổi mật khẩu</button></form></section>
</div>
<?php require __DIR__.'/../includes/footer.php'; ?>
