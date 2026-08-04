<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$ad_id = $_GET['id'] ?? 0;

// Проверяем владельца и статус объявления
$stmt = $pdo->prepare("SELECT * FROM ads WHERE id = ? AND user_id = ? AND status = 'active'");
$stmt->execute([$ad_id, $user_id]);
$ad = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ad) {
    die("Объявление не найдено или недоступно.");
}

// Проверяем, не поднято ли уже
if ($ad['promoted_until'] && strtotime($ad['promoted_until']) > time()) {
    die("Объявление уже поднято до " . date('d.m.Y H:i', strtotime($ad['promoted_until'])));
}

// Активируем поднятие на 24 часа
$promoted_until = date('Y-m-d H:i:s', strtotime('+24 hours'));
$stmt = $pdo->prepare("UPDATE ads SET is_promoted = 1, promoted_until = ? WHERE id = ?");
$stmt->execute([$promoted_until, $ad_id]);

header('Location: /account.php?promoted=1');
exit;