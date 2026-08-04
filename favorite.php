<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/mailer.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$ad_id = $_GET['ad_id'] ?? 0;

// Проверяем объявление
$stmt = $pdo->prepare("SELECT id, user_id, title FROM ads WHERE id = ? AND status = 'active'");
$stmt->execute([$ad_id]);
$ad = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ad) {
    die("Объявление не найдено.");
}

// Текущий статус избранного
$stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND ad_id = ?");
$stmt->execute([$user_id, $ad_id]);
$exists = $stmt->fetch();

if ($exists) {
    // Удаляем из избранного
    $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND ad_id = ?");
    $stmt->execute([$user_id, $ad_id]);
} else {
    // Добавляем в избранное
    $stmt = $pdo->prepare("INSERT INTO favorites (user_id, ad_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $ad_id]);

    // Отправляем уведомление продавцу
    $seller_stmt = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
    $seller_stmt->execute([$ad['user_id']]);
    $seller = $seller_stmt->fetch(PDO::FETCH_ASSOC);
    if ($seller && $seller['email'] && $ad['user_id'] != $user_id) { // не себе самому
        $buyer_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $buyer_stmt->execute([$user_id]);
        $buyer = $buyer_stmt->fetch(PDO::FETCH_ASSOC);
        $buyer_name = $buyer ? $buyer['name'] : 'Пользователь';

        $subject = "Ваше объявление добавлено в избранное";
        $body = "Здравствуйте, " . ($seller['name'] ?: 'продавец') . "!\n\n"
              . "Пользователь " . $buyer_name . " добавил ваше объявление «" . $ad['title'] . "» в избранное.\n"
              . "Возможно, он скоро свяжется с вами.\n\n"
              . "С уважением,\nКоманда Lanot";
        send_lanot_mail($seller['email'], $subject, $body);

        // Отправляем push-уведомление продавцу
        require_once __DIR__ . '/onesignal-send.php';
        send_push_notification(
            "Объявление в избранном",
            "Пользователь добавил ваше объявление «{$ad['title']}» в избранное.",
            SITE_URL . "/ad.php?id={$ad_id}",
            $seller['email'] ?? null
        );
    }
}

header('Location: /ad.php?id=' . $ad_id);
exit;