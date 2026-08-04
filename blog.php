<?php
require_once __DIR__ . '/config.php';

// Получаем все статьи, отсортированные по дате публикации (новые сверху)
$stmt = $pdo->query("SELECT id, title, slug, excerpt, image, published_at FROM blog ORDER BY published_at DESC");
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Blog",
  "name": "Блог Lanot",
  "url": "<?= SITE_URL ?>/blog.php",
  "description": "Полезные статьи о выборе детских товаров: коляски, автокресла, игрушки, одежда.",
  "blogPost": [
    <?php $blogIndex = 0; foreach ($articles as $article): ?>
    {
      "@type": "BlogPosting",
      "headline": "<?= h($article['title']) ?>",
      "url": "<?= SITE_URL ?>/article.php?slug=<?= urlencode($article['slug']) ?>",
      "datePublished": "<?= date('c', strtotime($article['published_at'])) ?>"
    }<?= ++$blogIndex < count($articles) ? ',' : '' ?>
    <?php endforeach; ?>
  ]
}
</script>
    <meta charset="UTF-8">
    <title>Блог для родителей — полезные статьи о детских товарах | Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Читайте полезные статьи о выборе детских товаров: коляски, автокресла, игрушки, одежда. Советы, гиды и рекомендации для родителей на Lanot.">
    <meta property="og:title" content="Блог для родителей — полезные статьи о детских товарах | Lanot">
<meta property="og:description" content="Читайте полезные статьи о выборе детских товаров: коляски, автокресла, игрушки, одежда. Советы, гиды и рекомендации для родителей на Lanot.">
<meta property="og:image" content="<?= SITE_URL ?>/favicon.ico">
<meta property="og:url" content="<?= SITE_URL ?>/blog.php">
<meta property="og:type" content="website">
<link rel="canonical" href="<?= SITE_URL ?>/blog.php">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 800px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { color: #333; }
        .article-item { border-bottom: 1px solid #eee; padding: 20px 0; }
        .article-item:last-child { border-bottom: none; }
        .article-item h2 { margin: 0 0 5px; font-size: 20px; }
        .article-item h2 a { color: #f6851b; text-decoration: none; }
        .article-item .date { color: #999; font-size: 14px; margin-bottom: 10px; }
        .article-item .excerpt { color: #555; line-height: 1.6; }
        .empty-message { text-align: center; padding: 60px 0; color: #888; }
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
        <h1>Блог Lanot</h1>
        <?php if (empty($articles)): ?>
            <div class="empty-message">
                <h2>Статей пока нет</h2>
                <p>Скоро здесь появятся полезные материалы для родителей.</p>
            </div>
        <?php else: ?>
            <?php foreach ($articles as $article): ?>
                <div class="article-item">
                    <h2><a href="/article.php?slug=<?= urlencode($article['slug']) ?>"><?= h($article['title']) ?></a></h2>
                    <div class="date"><?= date('d.m.Y', strtotime($article['published_at'])) ?></div>
                    <?php if ($article['excerpt']): ?>
                        <div class="excerpt"><?= nl2br(h($article['excerpt'])) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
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