<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$ad_id = $_POST['ad_id'] ?? 0;
$rating = (int)($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

if ($rating < 1 || $rating > 5) {
    die('Некорректная оценка.');
}

// Получаем объявление и продавца
$stmt = $pdo->prepare("SELECT user_id FROM ads WHERE id = ? AND status = 'active'");
$stmt->execute([$ad_id]);
$ad = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ad) die('Объявление не найдено.');

$seller_id = $ad['user_id'];
$reviewer_id = $_SESSION['user_id'];

if ($seller_id == $reviewer_id) {
    die('Нельзя оставить отзыв самому себе.');
}

// Проверка на повторный отзыв
$stmt = $pdo->prepare("SELECT id FROM reviews WHERE ad_id = ? AND reviewer_id = ?");
$stmt->execute([$ad_id, $reviewer_id]);
if ($stmt->fetch()) {
    die('Вы уже оставили отзыв на это объявление.');
}

// Сохраняем отзыв
$product_name = $pdo->prepare("SELECT title FROM ads WHERE id = ?");
$product_name->execute([$ad_id]);
$product_name = $product_name->fetchColumn();

$stmt = $pdo->prepare("INSERT INTO reviews (ad_id, product_name, reviewer_id, seller_id, rating, comment) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->execute([$ad_id, $product_name, $reviewer_id, $seller_id, $rating, $comment]);
    // Отправляем push-уведомление продавцу
    require_once __DIR__ . '/onesignal-send.php';
    $sellerEmail = $pdo->prepare("SELECT email FROM users WHERE id = ?");
    $sellerEmail->execute([$seller_id]);
    $email = $sellerEmail->fetchColumn();
    if ($email) {
        send_push_notification(
            "Новый отзыв",
            "Покупатель оставил отзыв о вашем объявлении.",
            SITE_URL . "/ad.php?id={$ad_id}",
            $email
        );
    }
header('Location: /ad.php?id=' . $ad_id . '&reviewed=1');
exit;