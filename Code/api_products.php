<?php
require_once __DIR__ . '/config/db.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);

$sql = "SELECT * FROM products WHERE 1=1";
$params = [];

if ($q !== '') {
    $sql .= " AND name LIKE ?";
    $params[] = '%' . $q . '%';
}
if ($categoryId && $categoryId > 0) {
    $sql .= " AND category_id = ?";
    $params[] = $categoryId;
}
$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$data = array_map(function ($p) {
    return [
        'id' => (int) $p['id'],
        'name' => $p['name'],
        'price' => getEffectivePrice($p),
        'stock' => (int) ($p['stock'] ?? 0),
        'image' => $p['image'] ?: 'https://via.placeholder.com/400x250?text=StudyMart',
    ];
}, $rows);

echo json_encode(['products' => $data]);