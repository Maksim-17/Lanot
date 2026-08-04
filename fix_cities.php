<?php
require_once __DIR__ . '/config.php';
$stmt = $pdo->query("SELECT id, city FROM ads");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $new_city = mb_convert_case(mb_strtolower(trim($row['city']), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    if ($new_city !== $row['city']) {
        $upd = $pdo->prepare("UPDATE ads SET city = ? WHERE id = ?");
        $upd->execute([$new_city, $row['id']]);
    }
}
echo "Города обновлены.";