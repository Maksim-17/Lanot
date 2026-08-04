<?php
require_once __DIR__ . '/config.php';

$slug = $_GET['slug'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM blog WHERE slug = ?");
$stmt->execute([$slug]);
$article = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$article) {
    http_response_code(404);
    echo "<h1>Статья не найдена</h1>";
    echo "<p><a href='/blog.php'>← Все статьи</a></p>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= h($article['title']) ?> | Блог Lanot — доска объявлений детских товаров</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= h(mb_strlen($article['excerpt']) > 160 ? mb_substr($article['excerpt'], 0, 157) . '...' : $article['excerpt']) ?>">
    <meta property="og:title" content="<?= h($article['title']) ?> | Lanot">
<meta property="og:description" content="<?= h(mb_strlen($article['excerpt']) > 160 ? mb_substr($article['excerpt'], 0, 157) . '...' : $article['excerpt']) ?>">
<meta property="og:type" content="article">
<meta property="og:url" content="<?= SITE_URL ?>/article.php?slug=<?= urlencode($article['slug']) ?>">
<meta property="og:image" content="<?= !empty($article['image']) ? SITE_URL . '/' . $article['image'] : SITE_URL . '/favicon.ico' ?>">
<link rel="canonical" href="<?= SITE_URL ?>/article.php?slug=<?= urlencode($article['slug']) ?>">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 800px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .article-header { margin-bottom: 20px; }
        .article-header h1 { color: #333; margin: 0 0 10px; }
        .article-header .date { color: #999; font-size: 14px; }
        .article-content { line-height: 1.8; color: #444; }
        .article-content h2 { color: #333; margin: 25px 0 15px; }
        .article-content p { margin-bottom: 15px; }
                .breadcrumbs { margin-bottom: 15px; font-size: 14px; color: #888; }
        .breadcrumbs a { color: #888; text-decoration: none; }
        .breadcrumbs a:hover { text-decoration: underline; }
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
     <!-- Структурированные данные для статьи -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "BlogPosting",
  "headline": "<?= h($article['title']) ?>",
  "description": "<?= h(mb_strlen($article['excerpt']) > 160 ? mb_substr($article['excerpt'], 0, 157) . '...' : $article['excerpt']) ?>",
  "datePublished": "<?= date('c', strtotime($article['published_at'])) ?>",
  "dateModified": "<?= date('c', strtotime($article['updated_at'] ?? $article['published_at'])) ?>"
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
<body>
<?php require_once __DIR__ . '/header.php'; ?>


    <div class="container">
        <div class="breadcrumbs" style="margin-bottom: 15px; font-size: 14px; color: #888;">
    <a href="/?v=<?= time() ?>">Главная</a>
    <a href="/blog.php">Блог</a> →
    <?= h($article['title']) ?>
</div>
        <div class="article-header">
            <h1><?= h($article['title']) ?></h1>
            <div class="date">Опубликовано: <?= date('d.m.Y', strtotime($article['published_at'])) ?></div>
        </div>
        <div class="article-content">
            <?= $article['content'] ?>
        </div>
        <p style="margin-top: 30px;"><a href="/blog.php">← Все статьи</a></p>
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