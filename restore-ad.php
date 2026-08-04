<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$ad_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Проверяем, что объявление принадлежит пользователю и находится в статусе deleted
$stmt = $pdo->prepare("SELECT id FROM ads WHERE id = ? AND user_id = ? AND status = 'deleted'");
$stmt->execute([$ad_id, $user_id]);
if ($stmt->fetch()) {
    // Восстанавливаем объявление (меняем статус на active)
    $stmt = $pdo->prepare("UPDATE ads SET status = 'active' WHERE id = ? AND user_id = ?");
    $stmt->execute([$ad_id, $user_id]);
}

header('Location: /account.php');
exit;