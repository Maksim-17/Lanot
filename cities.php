<?php
require_once __DIR__ . '/config.php';

// Получаем список всех городов, где есть активные объявления
$stmt = $pdo->query("
    SELECT DISTINCT city
    FROM ads
    WHERE status = 'active' AND city != ''
    ORDER BY city
");
$cities = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Для каждого города получим количество объявлений по категориям (простая версия)
$city_data = [];
foreach ($cities as $city) {
    $stmt = $pdo->prepare("
        SELECT c.slug, c.name, COUNT(a.id) AS cnt
        FROM ads a
        JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'active' AND a.city = ?
        GROUP BY c.slug, c.name
        ORDER BY cnt DESC
    ");
    $stmt->execute([$city]);
    $city_data[$city] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Все города — Lanot</title>
    <meta name="description" content="Объявления детских товаров в разных городах России. Выберите свой город и найдите нужный товар.">
    <meta property="og:title" content="Все города — Lanot">
<meta property="og:description" content="Объявления детских товаров в разных городах России. Выберите свой город и найдите нужный товар.">
<meta property="og:image" content="<?= SITE_URL ?>/favicon.ico">
<meta property="og:url" content="<?= SITE_URL ?>/cities.php">
<meta property="og:type" content="website">
<link rel="canonical" href="<?= SITE_URL ?>/cities.php">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 800px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { color: #333; }
        .city-block { margin-bottom: 25px; }
        .city-block h2 { margin-bottom: 10px; color: #f6851b; }
        .city-links { display: flex; flex-wrap: wrap; gap: 10px; }
        .city-links a { background: #fafafa; border: 1px solid #eee; border-radius: 6px; padding: 5px 10px; font-size: 14px; }
        a { color: #f6851b; text-decoration: none; }
        a:hover { text-decoration: underline; }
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
    <h1>Города, где есть объявления</h1>
    <?php if (empty($cities)): ?>
        <p>Пока нет объявлений ни в одном городе.</p>
    <?php else: ?>
        <?php foreach ($cities as $city): ?>
            <div class="city-block">
                <h2><?= h($city) ?></h2>
                <div class="city-links">
                    <?php foreach ($city_data[$city] as $cat): ?>
                        <a href="/<?= $cat['slug'] . '/' . urlencode($city) ?>">
                            <?= h($cat['name']) ?> (<?= $cat['cnt'] ?>)
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <p style="margin-top:20px;"><a href="/?v=<?= time() ?>">← На главную</a></p>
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