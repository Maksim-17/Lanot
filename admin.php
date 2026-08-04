<?php
require_once __DIR__ . '/config.php';

// Только для админов
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}
$stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !in_array($user['email'], ADMIN_EMAILS)) {
    die('Доступ запрещён.');
}

// Обработка действий: изменить статус или удалить
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ad_id'], $_POST['action'])) {
    $ad_id = (int)$_POST['ad_id'];
    $action = $_POST['action'];

    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM ads WHERE id = ?");
        $stmt->execute([$ad_id]);
    } elseif (in_array($action, ['active', 'blocked', 'deleted'])) {
        $stmt = $pdo->prepare("UPDATE ads SET status = ? WHERE id = ?");
        $stmt->execute([$action, $ad_id]);
    }
    header('Location: /admin.php');
    exit;
}

// Фильтр по статусу
$status_filter = $_GET['status'] ?? '';
$where = "1=1";
$params = [];
if ($status_filter !== '') {
    $where = "status = ?";
    $params[] = $status_filter;
}

// Получаем объявления
$stmt = $pdo->prepare("
    SELECT a.id, a.title, a.price, a.city, a.status, a.created_at, u.email AS user_email, c.name AS category
    FROM ads a
    LEFT JOIN users u ON a.user_id = u.id
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE $where
    ORDER BY a.created_at DESC
    LIMIT 100
");
$stmt->execute($params);
$ads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Статистика
$total_ads = $pdo->query("SELECT COUNT(*) FROM ads")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$active_ads = $pdo->query("SELECT COUNT(*) FROM ads WHERE status = 'active'")->fetchColumn();
$blocked_ads = $pdo->query("SELECT COUNT(*) FROM ads WHERE status = 'blocked'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 1100px; margin: 30px auto; }
        h1, h2 { color: #333; }
        .stats { display: flex; gap: 20px; margin-bottom: 30px; flex-wrap: wrap; }
        .stat-box { background: #fff; padding: 15px 25px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        .stat-box b { font-size: 24px; color: #f6851b; }
        table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        th, td { padding: 12px 10px; border-bottom: 1px solid #eee; text-align: left; }
        th { background: #fafafa; color: #666; }
        .status-active { color: green; }
        .status-blocked { color: red; }
        .status-deleted { color: #999; text-decoration: line-through; }
        select, button { padding: 5px 10px; }
        a { color: #f6851b; }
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
    <h1>🛠️ Админ-панель Lanot</h1>
    <p><a href="/?v=<?= time() ?>">← На сайт</a> | <a href="/account.php">Личный кабинет</a></p>

    <div class="stats">
        <div class="stat-box">👥 Пользователи: <b><?= $total_users ?></b></div>
        <div class="stat-box">📦 Всего объявлений: <b><?= $total_ads ?></b></div>
        <div class="stat-box">✅ Активных: <b><?= $active_ads ?></b></div>
        <div class="stat-box">🚫 Заблокировано: <b><?= $blocked_ads ?></b></div>
    </div>

    <h2>Объявления</h2>
    <form method="get" style="margin-bottom:20px;">
        <label>Фильтр по статусу:</label>
        <select name="status" onchange="this.form.submit()">
            <option value="">Все</option>
            <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Активные</option>
            <option value="blocked" <?= $status_filter === 'blocked' ? 'selected' : '' ?>>Заблокированные</option>
            <option value="deleted" <?= $status_filter === 'deleted' ? 'selected' : '' ?>>Удалённые</option>
        </select>
    </form>

    <?php if (empty($ads)): ?>
        <p>Нет объявлений.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>ID</th>
                <th>Заголовок</th>
                <th>Категория</th>
                <th>Цена</th>
                <th>Город</th>
                <th>Пользователь</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
            <?php foreach ($ads as $ad): ?>
                <tr>
                    <td><?= $ad['id'] ?></td>
                    <td><a href="/ad.php?id=<?= $ad['id'] ?>" target="_blank"><?= h($ad['title']) ?></a></td>
                    <td><?= h($ad['category']) ?></td>
                    <td><?= format_price($ad['price']) ?></td>
                    <td><?= h($ad['city']) ?></td>
                    <td><?= h($ad['user_email']) ?></td>
                    <td class="status-<?= $ad['status'] ?>"><?= $ad['status'] ?></td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="ad_id" value="<?= $ad['id'] ?>">
                            <select name="action" onchange="this.form.submit()">
                                <option value="">Изменить</option>
                                <option value="active">✅ Активно</option>
                                <option value="blocked">🚫 Заблокировать</option>
                                <option value="deleted">🗑️ Удалить</option>
                            </select>
                        </form>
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