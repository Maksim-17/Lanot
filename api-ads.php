<?php
require_once __DIR__ . '/config.php';

// Параметры
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

$q = trim($_GET['q'] ?? '');
$city = trim($_GET['city'] ?? '');
$cat_slug = $_GET['cat'] ?? '';
$price_from = $_GET['price_from'] ?? '';
$price_to = $_GET['price_to'] ?? '';
$condition = $_GET['condition'] ?? '';
$sort = $_GET['sort'] ?? 'date_desc';
$sort_options = [
    'price_asc' => 'a.price ASC',
    'price_desc' => 'a.price DESC',
    'date_asc' => 'a.created_at ASC',
    'date_desc' => 'a.created_at DESC',
];
$sort_sql = $sort_options[$sort] ?? 'a.created_at DESC';

// Строим условия
$where = "a.status = 'active'";
$params = [];

if ($q !== '') {
    $where .= " AND (a.title LIKE ? OR a.description LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($city !== '') {
    $where .= " AND a.city LIKE ?";
    $params[] = "%$city%";
}
if ($cat_slug !== '') {
    $where .= " AND c.slug = ?";
    $params[] = $cat_slug;
}

if ($price_from !== '') {
    $where .= " AND a.price >= ?";
    $params[] = (int)$price_from;
}
if ($price_to !== '') {
    $where .= " AND a.price <= ?";
    $params[] = (int)$price_to;
}
if ($condition === 'new') {
    $where .= " AND a.item_condition = 'new'";
} elseif ($condition === 'used') {
    $where .= " AND a.item_condition = 'used'";
}

// Запрос
$sql = "
    SELECT a.id, a.title, a.price, a.city, a.created_at,
           (SELECT filename FROM photos WHERE ad_id = a.id AND is_main = 1 LIMIT 1) AS main_photo
    FROM ads a
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE $where
    ORDER BY (CASE WHEN a.promoted_until > NOW() THEN 0 ELSE 1 END), $sort_sql
    LIMIT $per_page OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Формируем результат
$result = [];
foreach ($ads as $ad) {
    $result[] = [
        'id' => $ad['id'],
        'title' => $ad['title'],
        'price' => $ad['price'] ? number_format($ad['price'], 0, ',', ' ') . ' ₽' : 'Бесплатно',
        'city' => $ad['city'],
        'main_photo' => $ad['main_photo'] ? '/uploads/' . $ad['main_photo'] : null,
        'created_at' => date('d.m.Y', strtotime($ad['created_at'])),
    ];
}

// Отдаём JSON
header('Content-Type: application/json; charset=utf-8');
echo json_encode($result, JSON_UNESCAPED_UNICODE);