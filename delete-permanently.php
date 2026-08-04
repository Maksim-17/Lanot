<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$ad_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Проверяем, что объявление принадлежит пользователю и удалено (мягко)
$stmt = $pdo->prepare("SELECT id FROM ads WHERE id = ? AND user_id = ? AND status = 'deleted'");
$stmt->execute([$ad_id, $user_id]);
if ($stmt->fetch()) {
    // Удаляем файлы фотографий с диска
    $photos = $pdo->prepare("SELECT filename FROM photos WHERE ad_id = ?");
    $photos->execute([$ad_id]);
    foreach ($photos->fetchAll(PDO::FETCH_COLUMN) as $filename) {
        $filepath = __DIR__ . '/uploads/' . $filename;
        if (file_exists($filepath)) {
            unlink($filepath);
        }
    }

    // Удаляем связанные записи из базы данных
    $stmt = $pdo->prepare("DELETE FROM photos WHERE ad_id = ?");
    $stmt->execute([$ad_id]);

    $stmt = $pdo->prepare("DELETE FROM favorites WHERE ad_id = ?");
    $stmt->execute([$ad_id]);

    $stmt = $pdo->prepare("DELETE FROM reviews WHERE ad_id = ?");
    $stmt->execute([$ad_id]);

    $stmt = $pdo->prepare("DELETE FROM messages WHERE ad_id = ?");
    $stmt->execute([$ad_id]);

    // Удаляем само объявление
    $stmt = $pdo->prepare("DELETE FROM ads WHERE id = ? AND user_id = ? AND status = 'deleted'");
    $stmt->execute([$ad_id, $user_id]);
}

header('Location: /account.php');
exit;