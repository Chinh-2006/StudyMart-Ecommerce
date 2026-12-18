<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/db.php';

$message = '';

// Thêm hoặc sửa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || text_length($name)>100 || text_length($description)>5000) {
        $message = 'Tên danh mục phải có từ 1–100 ký tự; mô tả tối đa 5000 ký tự.';
    } elseif ($id > 0) {
        $stmt = $conn->prepare("UPDATE categories SET name=?, description=? WHERE id=?");
        $stmt->bind_param("ssi", $name, $description, $id);
        $stmt->execute();
         header('Location: categories.php');
        exit;
    } else {
        $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $description);
        $stmt->execute();
        header('Location: categories.php');
        exit;
    }
}

// Xóa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $id = (int)$_POST['delete'];
    try {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $message = 'Đã xóa danh mục.';
    } catch (mysqli_sql_exception $e) {
        $message = 'Không xóa được: vẫn còn sản phẩm thuộc danh mục này.';
    }
}

// Lấy danh mục đang sửa (nếu có)
$editing = ['id' => 0, 'name' => '', 'description' => ''];
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT id, name, description FROM categories WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) { $editing = $row; }
}

$categories = $conn->query("SELECT * FROM categories ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>

    <meta charset="UTF-8">
    <title>Quản lý danh mục</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 30px auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background: #f0f0f0; }
        input[type=text], textarea { width: 100%; padding: 6px; margin: 4px 0 10px; box-sizing: border-box; }
        .msg { background: #e8f5e9; padding: 10px; margin-bottom: 15px; }
    </style>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="<?= sm_url('assets/admin.css') ?>?v=2">
</head>
<body>
<?php require __DIR__ . '/includes/layout.php'; ?>
    <h1>Quản lý danh mục</h1>

    <?php if ($message): ?>
        <div class="msg"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <h3><?= $editing['id'] ? 'Sửa danh mục' : 'Thêm danh mục' ?></h3>
    <form method="post"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
        <label>Tên danh mục</label>
        <input type="text" name="name" value="<?= htmlspecialchars($editing['name']) ?>">
        <label>Mô tả</label>
        <textarea name="description" rows="3"><?= htmlspecialchars($editing['description'] ?? '') ?></textarea>
        <button type="submit" name="save">Lưu</button>
        <?php if ($editing['id']): ?>
            <a href="categories.php">Hủy</a>
        <?php endif; ?>
    </form>

    <div class="admin-table"><table>
        <tr><th>ID</th><th>Tên</th><th>Mô tả</th><th>Thao tác</th></tr>
        <?php while ($c = $categories->fetch_assoc()): ?>
        <tr>
            <td><?= $c['id'] ?></td>
            <td><?= htmlspecialchars($c['name']) ?></td>
            <td><?= htmlspecialchars($c['description'] ?? '') ?></td>
            <td>
                <a href="?edit=<?= $c['id'] ?>">Sửa</a>
                <form method="post" style="display:inline" onsubmit="return confirm('Xóa danh mục này?')"><?= csrf_field() ?>
                    <button type="submit" name="delete" value="<?= $c['id'] ?>">Xóa</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table></div>
</main>
</body>
</html>
