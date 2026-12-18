<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/db.php';

$message = '';
$uploadDir = __DIR__ . '/../uploads/products/';
$uploadUrl = '../uploads/products/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Hàm upload ảnh: trả về tên file mới, '' nếu không có ảnh, hoặc false nếu lỗi
function uploadImage($uploadDir, &$error) {
    if (empty($_FILES['image']['name'])) {
        return '';
    }
    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload ảnh bị lỗi.';
        return false;
    }
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        $error = 'Chỉ cho phép ảnh jpg, png, gif, webp.';
        return false;
    }
    if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
        $error = 'Ảnh tối đa 2MB.';
        return false;
    }
    $tmp=$_FILES['image']['tmp_name'] ?? '';
    $info=is_uploaded_file($tmp)?@getimagesize($tmp):false;
    $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
    $mime=$info['mime']??'';
    if (!$info || !isset($allowed[$mime]) || $info[0]>5000 || $info[1]>5000) { $error='Ảnh không hợp lệ.'; return false; }
    $newName='p_'.bin2hex(random_bytes(16)).'.'.$allowed[$mime];
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newName)) {
        $error = 'Không lưu được ảnh.';
        return false;
    }
    return $newName;
}

// Thêm hoặc sửa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $id          = (int)($_POST['id'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $member      = ($_POST['member_price'] ?? '') === '' ? null : (float)$_POST['member_price'];
    $stock       = (int)($_POST['stock'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || text_length($name)>200 || $category_id <= 0 || $price <= 0 || $price>99999999 || !is_numeric($_POST['price']??null)) {
        $message = 'Vui lòng nhập tên, chọn danh mục và giá lớn hơn 0.';
    } elseif ($member !== null && ($member < 0 || $member > $price || !is_numeric($_POST['member_price']??null))) {
        $message = 'Giá thành viên không được cao hơn giá thường.';
    } elseif ($stock < 0 || filter_var($_POST['stock']??null,FILTER_VALIDATE_INT)===false || $stock>9999999) {
        $message = 'Tồn kho không được âm.';
    } else {
        $check=$pdo->prepare('SELECT 1 FROM categories WHERE id=?');$check->execute([$category_id]);
        if(!$check->fetchColumn()){ $message='Danh mục không tồn tại.'; } else {
        $error = '';
        $image = uploadImage($uploadDir, $error);
        if ($image === false) {
            $message = $error;
        } elseif ($id > 0) {
            if ($image !== '') {
                // xóa ảnh cũ
                $old = $conn->prepare("SELECT image FROM products WHERE id=?");
                $old->bind_param("i", $id);
                $old->execute();
                $oldRow = $old->get_result()->fetch_assoc();
                // Keep old files to avoid deleting shared images.
                $stmt = $conn->prepare("UPDATE products SET category_id=?, name=?, price=?, member_price=?, stock=?, description=?, image=? WHERE id=?");
                $stmt->bind_param("isddissi", $category_id, $name, $price, $member, $stock, $description, $image, $id);
            } else {
                $stmt = $conn->prepare("UPDATE products SET category_id=?, name=?, price=?, member_price=?, stock=?, description=? WHERE id=?");
                $stmt->bind_param("isddisi", $category_id, $name, $price, $member, $stock, $description, $id);
            }
            $stmt->execute();
            $message = 'Đã cập nhật sản phẩm.';
        } else {
            $stmt = $conn->prepare("INSERT INTO products (category_id, name, price, member_price, stock, description, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isddiss", $category_id, $name, $price, $member, $stock, $description, $image);
            $stmt->execute();
            $message = 'Đã thêm sản phẩm.';
        }
        }
    }
}

// Xóa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = (int)$_POST['delete'];
    try {
        $old = $conn->prepare("SELECT image FROM products WHERE id=?");
        $old->bind_param("i", $id);
        $old->execute();
        $oldRow = $old->get_result()->fetch_assoc();

        $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        // Keep old files to avoid deleting shared images.
        $message = 'Đã xóa sản phẩm.';
    } catch (mysqli_sql_exception $e) {
        $message = 'Không xóa được: sản phẩm này đã có trong đơn hàng.';
    }
}

// Sản phẩm đang sửa
$editing = ['id' => 0, 'category_id' => 0, 'name' => '', 'price' => '', 'member_price' => '', 'stock' => 0, 'description' => '', 'image' => ''];
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) { $editing = $row; }
}

$categories = $conn->query("SELECT id, name FROM categories ORDER BY name");
$catList = [];
while ($c = $categories->fetch_assoc()) { $catList[] = $c; }

$products = $conn->query("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">
    <title>Quản lý sản phẩm</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 30px auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; vertical-align: middle; }
        th { background: #f0f0f0; }
        input[type=text], input[type=number], select, textarea { width: 100%; padding: 6px; margin: 4px 0 10px; box-sizing: border-box; }
        .msg { background: #e8f5e9; padding: 10px; margin-bottom: 15px; }
        .row { display: flex; gap: 15px; }
        .row > div { flex: 1; }
        img.thumb { width: 60px; height: 60px; object-fit: cover; }
    </style>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="<?= sm_url('assets/admin.css') ?>?v=2">
</head>
<body>
<?php require __DIR__ . '/includes/layout.php'; ?>
    <p><a href="categories.php">← Danh mục</a></p>
    <h1>Quản lý sản phẩm</h1>

    <?php if ($message): ?>
        <div class="msg"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (count($catList) === 0): ?>
        <p>Chưa có danh mục nào. Hãy <a href="categories.php">thêm danh mục</a> trước.</p>
    <?php else: ?>
    <h3><?= $editing['id'] ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?></h3>
    <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">

        <label>Tên sản phẩm</label>
        <input type="text" name="name" value="<?= htmlspecialchars($editing['name']) ?>">

        <label>Danh mục</label>
        <select name="category_id">
            <option value="0">-- Chọn danh mục --</option>
            <?php foreach ($catList as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $c['id'] == $editing['category_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <div class="row">
            <div>
                <label>Giá thường (VNĐ)</label>
                <input type="number" name="price" min="0" step="1" value="<?= htmlspecialchars((string)$editing['price']) ?>">
            </div>
            <div>
                <label>Giá thành viên (VNĐ)</label>
                <input type="number" name="member_price" min="0" step="1" value="<?= htmlspecialchars((string)($editing['member_price'] ?? '')) ?>">
            </div>
            <div>
                <label>Tồn kho</label>
                <input type="number" name="stock" min="0" value="<?= (int)$editing['stock'] ?>">
            </div>
        </div>

        <label>Ảnh sản phẩm (jpg, png, gif, webp, tối đa 2MB)</label>
        <?php if ($editing['image']): ?>
            <div><img class="thumb" src="<?= htmlspecialchars(sm_image($editing['image'])) ?>" alt=""> (để trống nếu giữ ảnh cũ)</div>
        <?php endif; ?>
        <input type="file" name="image" accept="image/*">

        <label>Mô tả</label>
        <textarea name="description" rows="3"><?= htmlspecialchars($editing['description'] ?? '') ?></textarea>

        <button type="submit" name="save">Lưu</button>
        <?php if ($editing['id']): ?>
            <a href="products.php">Hủy</a>
        <?php endif; ?>
    </form>
    <?php endif; ?>

    <div class="admin-table"><table>
        <tr><th>ID</th><th>Ảnh</th><th>Tên</th><th>Danh mục</th><th>Giá</th><th>Giá TV</th><th>Tồn kho</th><th>Thao tác</th></tr>
        <?php while ($p = $products->fetch_assoc()): ?>
        <tr>
            <td><?= $p['id'] ?></td>
            <td>
                <?php if ($p['image']): ?>
                    <img class="thumb" src="<?= htmlspecialchars(sm_image($p['image'])) ?>" alt="">
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($p['name']) ?></td>
            <td><?= htmlspecialchars($p['category_name']) ?></td>
            <td><?= number_format($p['price'], 0, ',', '.') ?>đ</td>
            <td><?= $p['member_price'] !== null ? number_format($p['member_price'], 0, ',', '.') . 'đ' : '-' ?></td>
            <td><?= (int)$p['stock'] ?></td>
            <td>
                <a href="?edit=<?= $p['id'] ?>">Sửa</a>
                <form method="post" style="display:inline" onsubmit="return confirm('Xóa sản phẩm này?')"><?= csrf_field() ?>
                    <button type="submit" name="delete" value="<?= $p['id'] ?>">Xóa</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table></div>
</main>
</body>
</html>
