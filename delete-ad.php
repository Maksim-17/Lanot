<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$ad_id = $_GET['id'] ?? 0;

// Проверка владельца
$stmt = $pdo->prepare("SELECT id FROM ads WHERE id = ? AND user_id = ?");
$stmt->execute([$ad_id, $_SESSION['user_id']]);
if ($stmt->fetch()) {
    // Мягкое удаление — меняем статус
    $stmt = $pdo->prepare("UPDATE ads SET status = 'deleted' WHERE id = ? AND user_id = ?");
    $stmt->execute([$ad_id, $_SESSION['user_id']]);
}

header('Location: /account.php');
exit;