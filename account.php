<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Данные пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Мои объявления
$stmt = $pdo->prepare("
    SELECT a.id, a.title, a.price, a.status, a.created_at, a.promoted_until, a.city, a.region, c.name AS category
    FROM ads a
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.user_id = ? AND a.status != 'deleted'
    ORDER BY a.created_at DESC
");
$stmt->execute([$user_id]);
$my_ads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем количество добавлений в избранное для каждого объявления пользователя
$ad_ids = array_column($my_ads, 'id');
$favorites_counts = [];
if (!empty($ad_ids)) {
    $placeholders = implode(',', array_fill(0, count($ad_ids), '?'));
    $stmt = $pdo->prepare("SELECT ad_id, COUNT(*) as cnt FROM favorites WHERE ad_id IN ($placeholders) GROUP BY ad_id");
    $stmt->execute($ad_ids);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $favorites_counts[$row['ad_id']] = $row['cnt'];
    }
}

// Получаем количество просмотров для каждого объявления пользователя
$views_counts = [];
if (!empty($ad_ids)) {
    $stmt = $pdo->prepare("SELECT ad_id, COUNT(*) as cnt FROM ad_views WHERE ad_id IN ($placeholders) GROUP BY ad_id");
    $stmt->execute($ad_ids);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $views_counts[$row['ad_id']] = $row['cnt'];
    }
}

// Избранное
$stmt = $pdo->prepare("
    SELECT a.id, a.title, a.price, a.city, a.created_at, c.name AS category,
           (SELECT filename FROM photos WHERE ad_id = a.id AND is_main = 1 LIMIT 1) AS main_photo
    FROM favorites f
    JOIN ads a ON f.ad_id = a.id
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE f.user_id = ? AND a.status = 'active'
    ORDER BY f.created_at DESC
");
$stmt->execute([$user_id]);
$favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Выход
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: /');
    exit;
}

$message = '';
if (isset($_GET['promoted'])) {
    $message = '<div style="background:#e6ffe6; padding:10px; border-radius:6px; margin-bottom:15px;">✅ Объявление успешно поднято на 24 часа!</div>';
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 1000px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        table th:nth-child(1) { width: auto; }
table th:nth-child(2) { width: 100px; }
table th:nth-child(3) { width: 90px; white-space: nowrap; }
table th:nth-child(4) { width: 70px; }
table th:nth-child(5) { width: 80px; }
table th:nth-child(6) { width: 35px; }
table th:nth-child(7) { width: 35px; }
table th:nth-child(8) { width: 140px; white-space: nowrap; }
        h1, h2 { color: #333; }
        .user-info { margin-bottom: 20px; }
        .btn { display: inline-block; padding: 8px 18px; background: #f6851b; color: #fff; border-radius: 9px; text-decoration: none; }
        .btn-logout { background: #999; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border-bottom: 1px solid #eee; padding: 10px 5px; text-align: left; vertical-align: middle; }
        th { color: #666; }
        a { color: #f6851b; }
        .fav-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; margin-top: 15px; }
        .fav-card { background: #fafafa; border-radius: 8px; padding: 10px; border: 1px solid #eee; }
        .fav-card img { width: 100%; height: 120px; object-fit: cover; border-radius: 4px; }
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
<!-- OneSignal SDK (без колокольчика, кнопка подписки/отписки) -->
<script src="https://cdn.onesignal.com/sdks/OneSignalSDK.js" defer></script>
<script>
    window.OneSignalDeferred = window.OneSignalDeferred || [];
    OneSignalDeferred.push(function(OneSignal) {
        OneSignal.init({
            appId: "491080aa-d4af-49df-88ad-6ae941207205",
            notifyButton: { enable: false },
        });

        // Функция обновления вида кнопки
        function updateButton(isEnabled) {
            const btn = document.getElementById('push-subscribe-btn');
            if (btn) {
                if (isEnabled) {
                    btn.textContent = '🔔 Уведомления включены';
                    btn.style.background = '#4CAF50';
                } else {
                    btn.textContent = '🔔 Включить уведомления';
                    btn.style.background = '#6A4C93';
                }
            }
        }

        // Проверяем статус с небольшой задержкой (SDK может не успеть)
        setTimeout(function() {
            OneSignal.isPushNotificationsEnabled(function(isEnabled) {
                updateButton(isEnabled);
            });
        }, 500);

        // При изменении разрешения (пользователь разрешил/запретил в браузере)
        OneSignal.on('notificationPermissionChange', function(permissionChange) {
            updateButton(permissionChange.to === 'granted');
        });

        // При изменении статуса подписки (включена/выключена)
        OneSignal.on('subscriptionChange', function(isSubscribed) {
            updateButton(isSubscribed);
        });
    });

    function togglePush() {
        OneSignalDeferred.push(function(OneSignal) {
            OneSignal.isPushNotificationsEnabled(function(isEnabled) {
                if (isEnabled) {
                    OneSignal.setSubscription(false);
                } else {
                    OneSignal.registerForPushNotifications();
                    OneSignal.setExternalUserId("<?= h($user['email']) ?>");
                }
            });
        });
    }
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

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-right: 5px;">
    <a href="/?v=<?= time() ?>" style="font-size: 28px; font-weight: bold; color: #f6851b; text-decoration: none; margin-left: 40px; margin-top: 10px;">Lanot<span style="color:#333; font-weight:300;">.ru</span></a>
    <div style="font-size: 14px; margin-right: 10px; margin-top: 10px;">
        <a href="/messages.php" style="color: #666; text-decoration: none;">
    💬 Сообщения
    <?php
    $unread = getUnreadCount($_SESSION['user_id']);
    if ($unread > 0) {
        echo ' <span style="background: #f6851b; color: white; border-radius: 12px; padding: 2px 8px; font-size: 12px; margin-left: 5px;">' . $unread . '</span>';
    }
    ?>
</a>
        <span style="color: #ccc; margin: 0 10px;">|</span>
        <a href="/?logout=1" style="color: #666; text-decoration: none;">Выйти</a>
    </div>
</div>

<div class="container">
    <?= $message ?>
    <h1>Личный кабинет</h1>
    <div class="user-info">
        <p><strong><?= h($user['name']) ?></strong> (<?= h($user['email']) ?>)</p>
        <p><?= h($user['city']) ?><?= !empty($user['city']) ? ', ' : '' ?>тел. <?= h($user['phone']) ?></p>
    </div>
<a href="/edit-profile.php" style="font-size: 14px; color: #f6851b; display: inline-block; margin-bottom: 10px;">✏️ Редактировать профиль</a>
<br>
<a href="/post-ad.php" class="btn" style="margin-bottom: 10px;">➕ Подать объявление</a>
<button id="push-subscribe-btn" onclick="togglePush()" class="btn" style="background:#6A4C93;">🔔 Включить уведомления</button>


    <h2>Мои объявления</h2>
    <?php if (empty($my_ads)): ?>
        <p>У вас пока нет объявлений.</p>
    <?php else: ?>
    <table>
        <tr>
    <th>Заголовок</th>
    <th>Категория</th>
    <th>Цена</th>
    <th>Статус</th>
    <th>Дата</th>
    <th>👁</th>
    <th>❤️</th>
    <th>Действия</th>
        </tr>
        <?php foreach ($my_ads as $ad): ?>
            <tr>
                <td>
    <a href="/ad.php?id=<?= $ad['id'] ?>"><?= h($ad['title']) ?></a>
    <br><small><?= h($ad['city']) ?><?= !empty($ad['region']) ? ', ' . h($ad['region']) : '' ?></small>
</td>
                <td><?= h($ad['category']) ?></td>
                <td><?= format_price($ad['price']) ?></td>
                <td><?= $ad['status'] === 'active' ? 'Активно' : ($ad['status'] === 'blocked' ? 'Заблокировано' : 'Удалено') ?></td>
                <td><?= date('d.m.Y', strtotime($ad['created_at'])) ?></td>
                    <td><?= $views_counts[$ad['id']] ?? 0 ?></td>
                <td><?= $favorites_counts[$ad['id']] ?? 0 ?></td>
                                <td style="white-space: nowrap;">

    <a href="/edit-ad.php?id=<?= $ad['id'] ?>" title="Редактировать">✏️</a>
    <a href="/delete-ad.php?id=<?= $ad['id'] ?>" title="Удалить" onclick="return confirm('Удалить объявление?')">🗑️</a>
    <?php if ($ad['status'] === 'active'): ?>
        <?php if ($ad['promoted_until'] && strtotime($ad['promoted_until']) > time()): ?>
            <span title="Поднято до <?= date('d.m.Y H:i', strtotime($ad['promoted_until'])) ?>" style="color:gold;">⭐</span>
        <?php else: ?>
            <a href="/promote.php?id=<?= $ad['id'] ?>" title="Поднять в топ на 24 часа" style="color:gold;">🚀</a>
        <?php endif; ?>
    <?php endif; ?>
</td>
            </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <h2>Избранное</h2>
    <?php if (empty($favorites)): ?>
        <p>Вы пока ничего не добавили в избранное.</p>
    <?php else: ?>
        <div class="fav-grid">
            <?php foreach ($favorites as $fav): ?>
                <a class="fav-card" href="/ad.php?id=<?= $fav['id'] ?>">
                    <?php if ($fav['main_photo']): ?>
                        <img src="/uploads/<?= h($fav['main_photo']) ?>" alt="">
                    <?php else: ?>
                        <div style="height:120px;background:#eee;display:flex;align-items:center;justify-content:center;font-size:30px;color:#ccc;">📷</div>
                    <?php endif; ?>
                    <div>
                        <strong><?= h($fav['title']) ?></strong>
                        <div><?= format_price($fav['price']) ?> — <?= h($fav['city']) ?></div>
                        <small><?= h($fav['category']) ?></small>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php
// Удалённые объявления
$stmt = $pdo->prepare("
    SELECT a.id, a.title, a.price, a.created_at, c.name AS category
    FROM ads a
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE a.user_id = ? AND a.status = 'deleted'
    ORDER BY a.created_at DESC
");
$stmt->execute([$user_id]);
$deleted_ads = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if (!empty($deleted_ads)): ?>
<h2>🗑️ Удалённые объявления</h2>
<table>
    <tr>
        <th>Заголовок</th>
        <th>Категория</th>
        <th>Цена</th>
        <th>Дата удаления</th>
        <th>Действия</th>
    </tr>
    <?php foreach ($deleted_ads as $ad): ?>
        <tr>
            <td><?= h($ad['title']) ?></td>
            <td><?= h($ad['category']) ?></td>
            <td><?= format_price($ad['price']) ?></td>
            <td><?= date('d.m.Y', strtotime($ad['created_at'])) ?></td>
            <td>
                <a href="/restore-ad.php?id=<?= $ad['id'] ?>" title="Восстановить" style="color:green;">↩️</a>
                <a href="/delete-permanently.php?id=<?= $ad['id'] ?>" title="Удалить навсегда" onclick="return confirm('Объявление будет удалено безвозвратно. Продолжить?')" style="color:red;">❌</a>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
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