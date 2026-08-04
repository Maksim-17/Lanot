<?php
require_once __DIR__ . '/config.php';

// Базовый URL сайта
$base = SITE_URL;

// Устанавливаем заголовок XML
header('Content-Type: application/xml; charset=utf-8');

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

<!-- Главная страница -->
<url>
    <loc><?= $base ?>/</loc>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
</url>

<!-- Статические страницы -->
<url>
    <loc><?= $base ?>/about.php</loc>
    <changefreq>monthly</changefreq>
    <priority>0.3</priority>
</url>
<url>
    <loc><?= $base ?>/privacy.php</loc>
    <changefreq>yearly</changefreq>
    <priority>0.1</priority>
</url>
<url>
    <loc><?= $base ?>/cities.php</loc>
    <changefreq>weekly</changefreq>
    <priority>0.7</priority>
</url>

<?php
// Категории
$cats = $pdo->query("SELECT slug FROM categories")->fetchAll(PDO::FETCH_COLUMN);
foreach ($cats as $slug): ?>
<url>
    <loc><?= $base ?>/<?= $slug ?></loc>
    <changefreq>daily</changefreq>
    <priority>0.9</priority>
</url>
<?php endforeach; ?>

<?php
// Активные объявления
$ads = $pdo->query("SELECT id FROM ads WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($ads as $ad_id): ?>
<url>
    <loc><?= $base ?>/ad.php?id=<?= $ad_id ?></loc>
    <lastmod><?= date('c') ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority>0.8</priority>
</url>
<?php endforeach; ?>

<?php
// Геостраницы: для каждой категории — все города, где есть объявления
$catSlugs = $pdo->query("SELECT slug FROM categories")->fetchAll(PDO::FETCH_COLUMN);
foreach ($catSlugs as $slug):
    $stmt = $pdo->prepare("SELECT DISTINCT city FROM ads WHERE status = 'active' AND city != '' AND category_id = (SELECT id FROM categories WHERE slug = ?)");
    $stmt->execute([$slug]);
    $cities = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($cities as $city):
        $encoded_city = urlencode($city); ?>
<url>
    <loc><?= $base ?>/<?= $slug ?>/<?= $encoded_city ?></loc>
    <changefreq>weekly</changefreq>
    <priority>0.7</priority>
</url>
<?php endforeach;
endforeach; ?>

</urlset>