<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Получаем все диалоги (последнее сообщение в каждом объявлении)
$stmt = $pdo->prepare("
    SELECT m.ad_id, a.title, 
           MAX(m.created_at) as last_msg_time,
           (SELECT message FROM messages WHERE ad_id = m.ad_id ORDER BY created_at DESC LIMIT 1) as last_msg,
           (SELECT COUNT(*) FROM messages WHERE ad_id = m.ad_id AND receiver_id = ? AND is_read = 0) as unread,
           (SELECT u.name FROM users u WHERE u.id = IF(a.user_id = ?, 
                (SELECT DISTINCT sender_id FROM messages WHERE ad_id = m.ad_id AND sender_id != ? LIMIT 1), 
                a.user_id)) as interlocutor
    FROM messages m
    JOIN ads a ON m.ad_id = a.id
    WHERE m.sender_id = ? OR m.receiver_id = ?
    GROUP BY m.ad_id
    ORDER BY last_msg_time DESC
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id]);
$dialogs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мои сообщения — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 30px auto; background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); padding: 20px; }
        h1, h2 { color: #333; }
        .dialog { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #eee; }
        .dialog .ad-title { font-weight: bold; color: #f6851b; text-decoration: none; }
        .dialog .unread { background: #f6851b; color: white; border-radius: 12px; padding: 2px 8px; font-size: 12px; margin-left: 8px; }
        .dialog .last-msg { color: #666; font-size: 14px; }
        .dialog .time { color: #999; font-size: 12px; }
        a { color: #f6851b; text-decoration: none; }
    </style>
    <!-- Yandex.Metrika counter -->
    <script type="text/javascript">
        (function(m,e,t,r,i,k,a){
            m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
            m[i].l=1*new Date();
            for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
            k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
        })(window, document,'script','https://mc.yandex.ru/metrika/tag.js?id=109445090', 'ym');
        ym(109445090, 'init', {ssr:true, webvisor:true, clickmap:true, ecommerce:"dataLayer", referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});
    </script>
    <noscript><div><img src="https://mc.yandex.ru/watch/109445090" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
    <!-- /Yandex.Metrika counter -->
<!-- OneSignal Push Notifications -->
<script src="https://cdn.onesignal.com/sdks/OneSignalSDK.js" defer></script>
<script>
    window.OneSignalDeferred = window.OneSignalDeferred || [];
    OneSignalDeferred.push(function(OneSignal) {
        OneSignal.init({
            appId: "491080aa-d4af-49df-88ad-6ae941207205",
            notifyButton: {
                enable: true,
                size: 'medium',
                theme: 'default',
                position: 'bottom-right',
                offset: { bottom: '20px', right: '20px' },
            },
            welcomeNotification: {
                title: "Lanot",
                message: "Спасибо за подписку! Теперь вы будете получать уведомления о новых сообщениях.",
            },
        });
    });
</script>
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
    <h1>Мои сообщения</h1>
    <?php if (empty($dialogs)): ?>
        <p>У вас пока нет сообщений.</p>
    <?php else: ?>
        <?php foreach ($dialogs as $d): ?>
            <div class="dialog">
                <div>
                    <a href="/chat.php?ad_id=<?= $d['ad_id'] ?>" class="ad-title">
                        <?= h($d['title']) ?>
                        <?php if ($d['unread'] > 0): ?>
                            <span class="unread">+<?= $d['unread'] ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="last-msg">
                        с <?= h($d['interlocutor'] ?? 'собеседником') ?>:
                        <?= h(mb_strlen($d['last_msg']) > 40 ? mb_substr($d['last_msg'], 0, 37) . '...' : $d['last_msg']) ?>
                    </div>
                </div>
                <div class="time"><?= date('d.m H:i', strtotime($d['last_msg_time'])) ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <p style="margin-top:20px;"><a href="/account.php">← В личный кабинет</a> | <a href="/?v=<?= time() ?>">На главную</a></p>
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