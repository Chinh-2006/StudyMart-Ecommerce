<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/db.php';

$messages = [
    'updated' => 'Đã cập nhật mã giảm giá.',
    'toggled' => 'Đã đổi trạng thái mã.',
    'deleted' => 'Đã xóa mã giảm giá.',
];
$message = $messages[$_GET['m'] ?? ''] ?? '';

// Thêm hoặc sửa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $id       = (int)($_POST['id'] ?? 0);
    $code     = strtoupper(trim($_POST['code'] ?? ''));
    $type     = $_POST['discount_type'] ?? '';
    $value    = (float)($_POST['discount_value'] ?? 0);
    $minOrder = (float)($_POST['min_order'] ?? 0);
    $expires  = ($_POST['expires_at'] ?? '') === '' ? null : $_POST['expires_at'];
    $active   = isset($_POST['is_active']) ? 1 : 0;

    if ($code === '' || !preg_match('/^[A-Z0-9_-]{1,40}$/', $code)) {
        $message = 'Mã chỉ gồm chữ, số, dấu - và _, không được để trống.';
    } elseif (!in_array($type, ['percent', 'fixed'])) {
        $message = 'Vui lòng chọn loại giảm giá.';
    } elseif (!is_numeric($_POST['discount_value']??null)||$value <= 0||$value>99999999) {
        $message = 'Giá trị giảm phải lớn hơn 0.';
    } elseif ($type === 'percent' && $value > 100) {
        $message = 'Giảm theo phần trăm không được quá 100%.';
    } elseif (!is_numeric($_POST['min_order']??null)||$minOrder < 0||$minOrder>99999999) {
        $message = 'Đơn tối thiểu không được âm.';
    } elseif ($expires!==null && (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$expires)||!checkdate((int)substr($expires,5,2),(int)substr($expires,8,2),(int)substr($expires,0,4)))) { $message='Ngày hết hạn không hợp lệ.'; } else {
        try {
            if ($id > 0) {
                $stmt = $conn->prepare("UPDATE coupons SET code=?, discount_type=?, discount_value=?, min_order=?, expires_at=?, is_active=? WHERE id=?");
                $stmt->bind_param("ssddsii", $code, $type, $value, $minOrder, $expires, $active, $id);
                $stmt->execute();
                header('Location: coupons.php?m=updated');
                exit;
            } else {
                $stmt = $conn->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_order, expires_at, is_active) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssddsi", $code, $type, $value, $minOrder, $expires, $active);
                $stmt->execute();
                $message = 'Đã thêm mã giảm giá.';
            }
        } catch (mysqli_sql_exception $e) {
            $message = ($e->getCode() == 1062) ? 'Mã này đã tồn tại.' : 'Không thể lưu mã giảm giá.';
        }
    }
}

// Bật/tắt
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle'])) {
    $id = (int)$_POST['toggle'];
    $stmt = $conn->prepare("UPDATE coupons SET is_active = 1 - is_active WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header('Location: coupons.php?m=toggled');
    exit;
}

// Xóa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = (int)$_POST['delete'];
    $stmt = $conn->prepare("DELETE FROM coupons WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header('Location: coupons.php?m=deleted');
    exit;
}

// Mã đang sửa
$editing = ['id' => 0, 'code' => '', 'discount_type' => 'percent', 'discount_value' => '', 'min_order' => 0, 'expires_at' => '', 'is_active' => 1];
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM coupons WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) { $editing = $row; }
}

$coupons = $conn->query("SELECT * FROM coupons ORDER BY id DESC");
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">
    <title>Quản lý mã giảm giá</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 30px auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; vertical-align: middle; }
        th { background: #f0f0f0; }
        input[type=text], input[type=number], input[type=date], select { width: 100%; padding: 6px; margin: 4px 0 10px; box-sizing: border-box; }
        .msg { background: #e8f5e9; padding: 10px; margin-bottom: 15px; }
        .row { display: flex; gap: 15px; }
        .row > div { flex: 1; }
        .on { color: green; } .off { color: #999; } .expired { color: #c62828; }
    </style>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="<?= sm_url('assets/admin.css') ?>?v=2">
</head>
<body>
<?php require __DIR__ . '/includes/layout.php'; ?>
    <p><a href="categories.php">← Danh mục</a> | <a href="products.php">Sản phẩm</a></p>
    <h1>Quản lý mã giảm giá</h1>

    <?php if ($message): ?>
        <div class="msg"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <h3><?= $editing['id'] ? 'Sửa mã giảm giá' : 'Thêm mã giảm giá' ?></h3>
    <form method="post"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">

        <label>Mã (ví dụ: GIAM10)</label>
        <input type="text" name="code" value="<?= htmlspecialchars($editing['code']) ?>">

        <div class="row">
            <div>
                <label>Loại giảm</label>
                <select name="discount_type">
                    <option value="percent" <?= $editing['discount_type'] === 'percent' ? 'selected' : '' ?>>Phần trăm (%)</option>
                    <option value="fixed" <?= $editing['discount_type'] === 'fixed' ? 'selected' : '' ?>>Số tiền cố định (đ)</option>
                </select>
            </div>
            <div>
                <label>Giá trị giảm</label>
                <input type="number" name="discount_value" min="0" step="1" value="<?= htmlspecialchars((string)$editing['discount_value']) ?>">
            </div>
            <div>
                <label>Đơn tối thiểu (đ)</label>
                <input type="number" name="min_order" min="0" step="1" value="<?= htmlspecialchars((string)$editing['min_order']) ?>">
            </div>
            <div>
                <label>Hết hạn (để trống = không hạn)</label>
                <input type="date" name="expires_at" value="<?= htmlspecialchars((string)($editing['expires_at'] ?? '')) ?>">
            </div>
        </div>

        <label><input type="checkbox" name="is_active" <?= $editing['is_active'] ? 'checked' : '' ?>> Đang hoạt động</label>
        <br><br>
        <button type="submit" name="save">Lưu</button>
        <?php if ($editing['id']): ?>
            <a href="coupons.php">Hủy</a>
        <?php endif; ?>
    </form>

    <div class="admin-table"><table>
        <tr><th>ID</th><th>Mã</th><th>Giảm</th><th>Đơn tối thiểu</th><th>Hết hạn</th><th>Trạng thái</th><th>Thao tác</th></tr>
        <?php while ($c = $coupons->fetch_assoc()): ?>
        <?php $expired = $c['expires_at'] !== null && $c['expires_at'] < $today; ?>
        <tr>
            <td><?= $c['id'] ?></td>
            <td><strong><?= htmlspecialchars($c['code']) ?></strong></td>
            <td>
                <?= $c['discount_type'] === 'percent'
                    ? rtrim(rtrim(number_format($c['discount_value'], 2, '.', ''), '0'), '.') . '%'
                    : number_format($c['discount_value'], 0, ',', '.') . 'đ' ?>
            </td>
            <td><?= number_format($c['min_order'], 0, ',', '.') ?>đ</td>
            <td><?= $c['expires_at'] ? htmlspecialchars($c['expires_at']) : 'Không hạn' ?></td>
            <td>
                <?php if ($expired): ?>
                    <span class="expired">Hết hạn</span>
                <?php elseif ($c['is_active']): ?>
                    <span class="on">Đang bật</span>
                <?php else: ?>
                    <span class="off">Đang tắt</span>
                <?php endif; ?>
            </td>
            <td>
                <a href="?edit=<?= $c['id'] ?>">Sửa</a>
                <form method="post" style="display:inline"><?= csrf_field() ?>
                    <button type="submit" name="toggle" value="<?= $c['id'] ?>"><?= $c['is_active'] ? 'Tắt' : 'Bật' ?></button>
                </form>
                <form method="post" style="display:inline" onsubmit="return confirm('Xóa mã này?')"><?= csrf_field() ?>
                    <button type="submit" name="delete" value="<?= $c['id'] ?>">Xóa</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table></div>
</main>
</body>
</html>
