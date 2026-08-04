<?php
require_once __DIR__ . '/config.php';

$ad_id = $_GET['ad_id'] ?? 0;
if (!$ad_id) die("Объявление не указано.");

// Данные объявления и продавца
$stmt = $pdo->prepare("SELECT a.title, a.user_id, u.email, u.name FROM ads a JOIN users u ON a.user_id = u.id WHERE a.id = ? AND a.status = 'active'");
$stmt->execute([$ad_id]);
$ad = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ad) die("Объявление не найдено.");

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message'] ?? '');
    $sender_name = trim($_POST['sender_name'] ?? '');
    $sender_email = trim($_POST['sender_email'] ?? '');
    $website = trim($_POST['website'] ?? '');

    // Если скрытое поле заполнено – это бот, сразу выдаём ложный успех и прекращаем
    if ($website !== '') {
        $success = 'Сообщение отправлено продавцу!';
    } else {
        // Обычная проверка для людей
        if (strlen($message) < 10) {
            $error = 'Сообщение должно быть не короче 10 символов.';
        } elseif (!filter_var($sender_email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Введите корректный email для ответа.';
        } else {
            $subject = "Сообщение по объявлению «{$ad['title']}»";
            $body = "Здравствуйте, {$ad['name']}!\n\n"
                  . "Пользователь {$sender_name} ({$sender_email}) написал вам:\n"
                  . "---\n{$message}\n---\n\n"
                  . "Объявление: " . SITE_URL . "/ad.php?id={$ad_id}\n\n"
                  . "Вы можете ответить отправителю напрямую по его email.\n\n"
                  . "С уважением,\nКоманда Lanot";

            $mailResult = send_lanot_mail($ad['email'], $subject, $body);
            if ($mailResult === true) {
                $success = 'Сообщение отправлено продавцу!';
            } else {
                $error = 'Не удалось отправить сообщение. Попробуйте позже.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Написать продавцу — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 500px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { margin-top: 0; }
        label { display: block; margin: 15px 0 5px; color: #555; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        button { margin-top: 20px; width: 100%; padding: 12px; background: #f6851b; color: #fff; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; }
        .error { color: red; }
        .success { color: green; }
        a { color: #f6851b; }
    </style>
<link rel="manifest" href="/manifest.json">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/service-worker.js')
                .then(registration => {
                    console.log('ServiceWorker registration successful');
                })
                .catch(err => {
                    console.log('ServiceWorker registration failed: ', err);
                });
        });
    }
</script>
</head>
<body>
<?php require_once __DIR__ . '/header.php'; ?>
<div class="container">
    <h1>Написать продавцу</h1>
    <p>По объявлению: <strong><?= h($ad['title']) ?></strong></p>
    <?php if ($success): ?>
        <div class="success"><?= h($success) ?></div>
        <p><a href="/ad.php?id=<?= $ad_id ?>">← Вернуться к объявлению</a></p>
    <?php else: ?>
        <?php if ($error): ?>
            <div class="error"><?= h($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <!-- Защита от спама: скрытое поле, люди его не видят и не заполняют -->
            <div style="position: absolute; left: -9999px;" aria-hidden="true">
                <input type="text" name="website" value="" autocomplete="off" tabindex="-1">
            </div>
            <label>Ваше имя</label>
            <input type="text" name="sender_name" required>
            <label>Ваш email (для ответа)</label>
            <input type="email" name="sender_email" required>
            <label>Сообщение</label>
            <textarea name="message" rows="5" required placeholder="Здравствуйте, меня заинтересовал ваш товар..."></textarea>
            <button type="submit">Отправить</button>
        </form>
        <p style="margin-top:15px;"><a href="/ad.php?id=<?= $ad_id ?>">← Вернуться к объявлению</a></p>
    <?php endif; ?>
</div>
<footer>
    <div class="container">
        <a href="/about.php">О нас</a> |
        <a href="/privacy.php">Политика конфиденциальности</a> |
        <a href="/cities.php">Все города</a> |
        <a href="/blog.php">Блог</a> |
        <a href="/qa.php">Вопросы и ответы</a> |
        <a href="https://vk.ru/club239419742" target="_blank" rel="noopener">Мы ВКонтакте</a> |
        Lanot © <?= date('Y') ?>
    </div>
</footer>
</body>
</html>