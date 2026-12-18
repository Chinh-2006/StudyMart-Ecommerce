<?php
require_once __DIR__ . '/../config/db.php';

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? sm_url('admin/index.php') : sm_url('index.php')));
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strval_input($_POST['email'] ?? '');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $attempt = $_SESSION['login_attempt'] ?? ['n'=>0,'until'=>0];
    if ($attempt['until'] < time()) $attempt=['n'=>0,'until'=>time()+300];

    if ($attempt['n'] >= 8) { $error='Thử lại sau 5 phút.'; } elseif ($email === '' || $password === '' || strlen($email)>150 || strlen($password)>4096) {
        $error = 'Vui lòng nhập email và mật khẩu.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, email, password, phone, address, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['login_attempt']);
            $_SESSION['csrf']=bin2hex(random_bytes(32));
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'address' => $user['address'],
                'role' => $user['role'],
            ];

            if ($user['role'] === 'admin') {
                header('Location: ' . sm_url('admin/index.php'));
            } else {
                header('Location: ' . sm_url('index.php'));
            }
            exit;
        }

        $_SESSION['login_attempt']=['n'=>$attempt['n']+1,'until'=>$attempt['until']];
        $error = 'Email hoặc mật khẩu không đúng.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="text-center text-primary fw-bold mb-3">Đăng nhập</h4>

                <?php if (isset($_GET['registered'])): ?>
                    <div class="alert alert-success">Đăng ký thành công. Bạn có thể đăng nhập ngay bây giờ.</div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action=""><?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Đăng nhập</button>
                </form>

                <div class="text-center mt-3 small">
                    Chưa có tài khoản? <a href="<?= sm_url('auth/register.php') ?>">Đăng ký</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
