<?php
require_once __DIR__ . '/../config/db.php';

if (isLoggedIn()) {
    header('Location: ' . sm_url('index.php'));
    exit;
}

$error = isset($_GET['exists']) ? 'Email này đã được đăng ký.' : '';
$fullName = '';
$email = '';
$phone = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = strval_input($_POST['full_name'] ?? '');
    $email = strval_input($_POST['email'] ?? '');
    $phone = strval_input($_POST['phone'] ?? '');
    $address = strval_input($_POST['address'] ?? '');
    $password = is_string($_POST['password'] ?? null)?$_POST['password']:'';
    $confirmPassword = is_string($_POST['confirm_password'] ?? null)?$_POST['confirm_password']:'';

    if ($fullName === '' || $email === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ họ tên, email và mật khẩu.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Định dạng email không hợp lệ.';
    } elseif (text_length($fullName)>100 || strlen($email)>150 || text_length($phone)>30 || text_length($address)>255) { $error='Thông tin quá dài.'; } elseif (strlen($password) < 8 || strlen($password)>72) {
        $error = 'Mật khẩu phải có từ 8 đến 72 byte.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } else {
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $checkStmt->execute([$email]);

        if ($checkStmt->fetch()) {
            $error = 'Email này đã được đăng ký.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $insertStmt = $pdo->prepare(
                'INSERT INTO users (full_name, email, password, phone, address, role) VALUES (?, ?, ?, ?, ?, ?)'
            );
            try { $insertStmt->execute([$fullName, $email, $passwordHash, $phone, $address, 'member']); } catch (PDOException $ex) { if ((string)$ex->getCode()==='23000') { redirect_to('auth/register.php?exists=1'); } throw $ex; }

            header('Location: ' . sm_url('auth/login.php?registered=1'));
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="text-center text-primary fw-bold mb-2">Đăng ký tài khoản thành viên</h4>
                <p class="text-muted small text-center mb-4">Đăng ký để mua sắm với giá ưu đãi dành cho thành viên.</p>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action=""><?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Họ và tên</label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($fullName) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($phone) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Địa chỉ</label>
                        <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($address) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu (tối thiểu 8 ký tự)</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nhập lại mật khẩu</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Đăng ký</button>
                </form>

                <div class="text-center mt-3 small">
                    Đã có tài khoản? <a href="<?= sm_url('auth/login.php') ?>">Đăng nhập ngay</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
