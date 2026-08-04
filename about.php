<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>О нас — Lanot</title>
    <meta name="description" content="Lanot — удобная доска объявлений для родителей. Продавайте и покупайте детские товары: коляски, автокресла, игрушки, одежду. Присоединяйтесь к сообществу!">
<meta property="og:title" content="О нас — доска объявлений детских товаров Lanot">
<meta property="og:description" content="Lanot — удобная доска объявлений для родителей. Продавайте и покупайте детские товары: коляски, автокресла, игрушки, одежду.">
<meta property="og:image" content="<?= SITE_URL ?>/favicon.ico">
<meta property="og:url" content="<?= SITE_URL ?>/about.php">
<meta property="og:type" content="website">
<link rel="canonical" href="<?= SITE_URL ?>/about.php">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 700px; margin: 30px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { color: #333; }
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
</div>
<div class="container">
    <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "AboutPage",
  "name": "О нас — Lanot",
  "description": "Lanot — удобная доска объявлений детских товаров. Покупайте и продавайте коляски, автокресла, игрушки, одежду.",
  "url": "<?= SITE_URL ?>/about.php"
}
</script>
    <h1>О нас</h1>
    <p><strong>Lanot</strong> — это удобная доска объявлений детских товаров, созданная для родителей, которые хотят выгодно покупать и продавать вещи для детей.</p>
    <p>Наша миссия — сделать покупку и продажу детских товаров простой, безопасной и доступной каждому. Мы верим, что хорошие вещи должны находить новых хозяев, а семейный бюджет — оставаться в порядке.</p>
    <p>На Lanot вы найдёте коляски, автокресла, игрушки, одежду, обувь, мебель и многое другое. Присоединяйтесь к нашему сообществу родителей!</p>
    <p>Свяжитесь с нами: <a href="mailto:lanot.help@mail.ru">lanot.help@mail.ru</a></p>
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
</div>

</body>
</html>