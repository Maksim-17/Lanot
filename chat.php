<?php
require_once __DIR__ . '/config.php';

// Только для авторизованных
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$ad_id = (int)($_GET['ad_id'] ?? 0);
$user_id = $_SESSION['user_id'];

// Получаем объявление
$stmt = $pdo->prepare("SELECT a.*, u.name AS seller_name, u.email AS seller_email FROM ads a JOIN users u ON a.user_id = u.id WHERE a.id = ? AND a.status = 'active'");
$stmt->execute([$ad_id]);
$ad = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ad) die("Объявление не найдено.");

$seller_id = $ad['user_id'];
$receiver_id = ($user_id == $seller_id) ? null : $seller_id; // если продавец смотрит, получатель – покупатель

// Если продавец зашёл в чат, получатель – тот, кто написал первым
if ($user_id == $seller_id) {
    $stmt = $pdo->prepare("SELECT DISTINCT sender_id FROM messages WHERE ad_id = ? AND receiver_id = ?");
    $stmt->execute([$ad_id, $user_id]);
    $buyer = $stmt->fetch(PDO::FETCH_ASSOC);
    $receiver_id = $buyer ? $buyer['sender_id'] : 0;
}

// Отправка сообщения
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $receiver_id) {
    $msg = trim($_POST['message'] ?? '');
    if ($msg) {
        $stmt = $pdo->prepare("INSERT INTO messages (ad_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$ad_id, $user_id, $receiver_id, $msg]);

        // Уведомление получателю на email
        // Уведомление получателю на email (только для первого непрочитанного сообщения)
        // Группировка уведомлений с задержкой 3 минуты
        $rcpt = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
        $rcpt->execute([$receiver_id]);
        $rcpt = $rcpt->fetch(PDO::FETCH_ASSOC);

        if ($rcpt && $rcpt['email']) {
            // Найти все непрочитанные и ещё не отправленные сообщения в этом диалоге,
            // которые старше 3 минут
            $stmtGroup = $pdo->prepare("
                SELECT COUNT(*) AS cnt
                FROM messages
                WHERE ad_id = ?
                  AND receiver_id = ?
                  AND sender_id = ?
                  AND is_read = 0
                  AND email_sent = 0
                  AND created_at <= NOW() - INTERVAL 3 MINUTE
            ");
            $stmtGroup->execute([$ad_id, $receiver_id, $user_id]);
            $group = $stmtGroup->fetch(PDO::FETCH_ASSOC);

            if ($group && $group['cnt'] > 0) {
                // Помечаем все такие сообщения как "email_sent = 1"
                $updateStmt = $pdo->prepare("
                    UPDATE messages
                    SET email_sent = 1
                    WHERE ad_id = ?
                      AND receiver_id = ?
                      AND sender_id = ?
                      AND is_read = 0
                      AND email_sent = 0
                      AND created_at <= NOW() - INTERVAL 3 MINUTE
                ");
                $updateStmt->execute([$ad_id, $receiver_id, $user_id]);

                $subject = "Новые сообщения в чате";
                $body = "Здравствуйте, {$rcpt['name']}!\n\n"
                      . "У вас {$group['cnt']} непрочитанных сообщений по объявлению «{$ad['title']}».\n"
                      . "Перейдите в чат, чтобы прочитать: " . SITE_URL . "/chat.php?ad_id={$ad_id}\n\n"
                      . "С уважением,\nКоманда Lanot";
                send_lanot_mail($rcpt['email'], $subject, $body);
            }
        }
            // Отправляем push-уведомление получателю
            require_once __DIR__ . '/onesignal-send.php';
            send_push_notification(
                "Новое сообщение в чате",
                "По объявлению «{$ad['title']}» пришло новое сообщение.",
                SITE_URL . "/chat.php?ad_id={$ad_id}",
                $rcpt['email'] ?? null
            );
        }
        header("Location: /chat.php?ad_id=$ad_id");
        exit;
    }
}

// Загружаем историю
$stmt = $pdo->prepare("SELECT m.*, u.name AS sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.ad_id = ? AND ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)) ORDER BY m.created_at");
$stmt->execute([$ad_id, $user_id, $receiver_id, $receiver_id, $user_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Помечаем как прочитанные
$stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE ad_id = ? AND receiver_id = ? AND is_read = 0");
$stmt->execute([$ad_id, $user_id]);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Чат — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); display: flex; flex-direction: column; min-height: 400px; max-height: 90vh; }
        .header { padding: 15px; border-bottom: 1px solid #eee; }
        .header a { color: #f6851b; text-decoration: none; }
        .messages { flex: 1; overflow-y: auto; padding: 15px 15px 25px 15px; display: flex; flex-direction: column; gap: 10px; }
        .msg { max-width: 80%; padding: 10px 14px; border-radius: 12px; line-height: 1.4; position: relative; }
        .msg.mine { align-self: flex-end; background: #f6851b; color: white; }
        .msg.other { align-self: flex-start; background: #f0f0f0; }
        .msg .time { font-size: 11px; opacity: 0.7; margin-top: 5px; }
        .footer { padding: 15px; border-top: 1px solid #eee; display: flex; gap: 10px; }
        .footer textarea { flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 8px; resize: none; height: 42px; }
        .footer button { padding: 10px 20px; background: #f6851b; color: white; border: none; border-radius: 8px; cursor: pointer; }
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
<?php require_once __DIR__ . '/header.php'; ?>
<div class="container">
    <div class="header">
        <a href="/ad.php?id=<?= $ad_id ?>">← К объявлению</a> |
        <strong><?= h($ad['title']) ?></strong>
    </div>
    <div class="messages" id="msgBox">
        <?php foreach ($messages as $m): ?>
            <div class="msg <?= $m['sender_id'] == $user_id ? 'mine' : 'other' ?>">
                <?= nl2br(h($m['message'])) ?>
                <div class="time"><?= date('H:i', strtotime($m['created_at'])) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($receiver_id): ?>
    <form class="footer" method="post">
        <textarea name="message" id="chatMessage" maxlength="1700" placeholder="Сообщение..." required style="overflow-y:auto; resize:none; min-height:42px;"></textarea>
<script>
(function() {
    var ta = document.getElementById('chatMessage');
    function autoResize() {
        ta.style.height = 'auto';
        ta.style.height = Math.min(ta.scrollHeight, 120) + 'px';
    }
    ta.addEventListener('input', autoResize);
    window.addEventListener('load', autoResize);
})();
</script>
        <button type="submit">▶</button>
    </form>
    <?php else: ?>
        <div class="footer" style="justify-content:center; color:#888;">Ожидайте первого сообщения от покупателя</div>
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
<script>
    window.addEventListener('load', function() {
        var msgBox = document.getElementById('msgBox');
        if (msgBox && msgBox.lastElementChild) {
            // Прокручиваем так, чтобы последнее сообщение было видно не у самого края,
            // а с зазором ~60px – остаётся видна одна строка предыдущего сообщения
            msgBox.scrollTop = msgBox.scrollHeight - msgBox.clientHeight - 60;
        }
    });
</script>

</body>
</html>