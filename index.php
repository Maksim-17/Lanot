<?php
require_once __DIR__ . '/config.php';
// Временная отладка сессии на главной




// Выход
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: /');
    exit;
}

// Параметры фильтрации
$q = trim($_GET['q'] ?? '');
$city = trim($_GET['city'] ?? '');
$cat_slug = $_GET['cat'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;

// Строим SQL-запрос с условиями
$where = "a.status = 'active'";
$params = [];

if ($q !== '') {
    $where .= " AND (a.title LIKE ? OR a.description LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($city !== '') {
    $where .= " AND a.city LIKE ?";
    $params[] = "%$city%";
}
if ($cat_slug !== '') {
    $where .= " AND c.slug = ?";
    $params[] = $cat_slug;
}
$price_from = $_GET['price_from'] ?? '';
$price_to = $_GET['price_to'] ?? '';
if ($price_from !== '') {
    $where .= " AND a.price >= ?";
    $params[] = (int)$price_from;
}
if ($price_to !== '') {
    $where .= " AND a.price <= ?";
    $params[] = (int)$price_to;
}

$condition = $_GET['condition'] ?? '';
if ($condition === 'new') {
    $where .= " AND a.item_condition = 'new'";
} elseif ($condition === 'used') {
    $where .= " AND a.item_condition = 'used'";
}

// Запрос объявлений для начальной загрузки (первая страница)
$sort = $_GET['sort'] ?? 'date_desc';
$sort_options = [
    'price_asc' => 'a.price ASC',
    'price_desc' => 'a.price DESC',
    'date_asc' => 'a.created_at ASC',
    'date_desc' => 'a.created_at DESC',
];
$sort_sql = $sort_options[$sort] ?? 'a.created_at DESC';
$sql = "
    SELECT a.id, a.title, a.price, a.city, a.item_condition, a.created_at, c.name AS category,
           (SELECT filename FROM photos WHERE ad_id = a.id AND is_main = 1 LIMIT 1) AS main_photo
    FROM ads a
    LEFT JOIN categories c ON a.category_id = c.id
    WHERE $where
    ORDER BY (CASE WHEN a.promoted_until > NOW() THEN 0 ELSE 1 END), $sort_sql
    LIMIT $per_page OFFSET 0
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ads = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Категории для меню
$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "Lanot",
  "url": "<?= SITE_URL ?>",
  "logo": "<?= SITE_URL ?>/favicon.ico",
  "sameAs": [
    "https://vk.ru/club239419742"
  ]
}
</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
    <title>Lanot — доска объявлений детских товаров</title>
    <meta name="description" content="Покупайте и продавайте детские товары: коляски, автокресла, игрушки, одежду и многое другое. Быстро, безопасно и выгодно.">
    <meta property="og:title" content="Lanot — доска объявлений детских товаров">
<meta property="og:description" content="Покупайте и продавайте детские товары: коляски, автокресла, игрушки, одежду и многое другое. Быстро, безопасно и выгодно.">
<meta property="og:image" content="<?= SITE_URL ?>/favicon.ico">
<meta property="og:url" content="<?= SITE_URL ?>/">
<meta property="og:type" content="website">
<link rel="canonical" href="<?= SITE_URL ?>/">
    <style>
        /* стили без изменений */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; line-height: 1.5; color: #333; background: #f5f5f5; }
        a { color: #f6851b; text-decoration: none; }
        a:hover { text-decoration: underline; }
        .container { max-width: 1000px; margin: 0 auto; padding: 0 15px; }
        header { background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.08); padding: 15px 0; margin-bottom: 20px; }
        header .logo { font-size: 28px; font-weight: bold; color: #f6851b; }
        header .logo span { color: #333; font-weight: 300; }
        nav { display: flex; gap: 20px; flex-wrap: wrap; margin-top: 10px; }
        nav a { color: #666; font-weight: 500; }
        .search-form { display: flex; gap: 10px; margin: 20px 0; flex-wrap: wrap; }
        .search-form input[type="text"] { flex: 1 1 200px; padding: 10px 15px; border: 1px solid #ddd; border-radius: 4px; font-size: 16px; }
        .search-form button { padding: 10px 25px; background: #f6851b; color: #fff; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; }
        .ads-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .ad-card { background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.06); transition: box-shadow 0.2s; display: flex; flex-direction: column; }
        .ad-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,0.12); }
        .ad-card img { width: 100%; height: 160px; object-fit: cover; background: #eee; display: block; }
        .ad-card .info { padding: 10px 15px 15px; flex: 1; display: flex; flex-direction: column; }
        .ad-card .price { font-size: 18px; font-weight: bold; color: #000; }
        .ad-card .title { font-size: 14px; color: #333; margin: 5px 0; line-height: 1.3; flex: 1; }
        .ad-card .meta { font-size: 12px; color: #999; display: flex; justify-content: space-between; }
        .empty-message { text-align: center; padding: 60px 0; color: #888; }
        footer { text-align: center; padding: 30px 0; color: #999; font-size: 14px; }
        #loading-indicator { text-align: center; padding: 20px; color: #888; display: none; }
        #end-message { text-align: center; padding: 20px; color: #888; display: none; }
    </style>
    <!-- Yandex.Metrika counter -->
    <script type="text/javascript">
        (function(m,e,t,r,i,k,a){
            m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
            m[i].l=1*new Date();
            for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
            k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
        })(window, document,'script','https://mc.yandex.ru/metrika/tag.js?id=109445090', 'ym');
        ym(109445090, 'init', {ssr:true, clickmap:true, ecommerce:"dataLayer", referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});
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

<?php require_once __DIR__ . '/menu.php'; ?>

    <main class="container">
        <h1 style="font-size: 24px; margin-bottom: 10px;">Детские товары — покупайте и продавайте выгодно</h1>
        <p style="margin-bottom: 20px;">Коляски, автокресла, игрушки, одежда и многое другое. Присоединяйтесь к сообществу родителей!</p>

        <!-- Форма поиска -->
        <form class="search-form" action="/?v=<?= time() ?>" method="get">
            <input type="text" name="q" placeholder="Что ищете? Например, коляска..." value="<?= h($q) ?>">
            <input type="text" name="city" placeholder="Город" value="<?= h($city) ?>">
            <input type="number" name="price_from" placeholder="Цена от, ₽" value="<?= h($_GET['price_from'] ?? '') ?>" style="width: 100px;">
<input type="number" name="price_to" placeholder="Цена до, ₽" value="<?= h($_GET['price_to'] ?? '') ?>" style="width: 100px;">
            <button type="submit">Найти</button>
            <div style="display: flex; gap: 15px; margin-top: 10px; font-size: 14px;">
    <span style="color: #666;">Состояние:</span>
<label><input type="radio" name="condition" value="" <?= empty($_GET['condition']) ? 'checked' : '' ?> onchange="this.form.submit()"> Все</label>
<label><input type="radio" name="condition" value="new" <?= ($_GET['condition'] ?? '') === 'new' ? 'checked' : '' ?> onchange="this.form.submit()"> Новое</label>
<label><input type="radio" name="condition" value="used" <?= ($_GET['condition'] ?? '') === 'used' ? 'checked' : '' ?> onchange="this.form.submit()"> Б/У</label>
</div>
        </form>
<div style="display: flex; gap: 10px; margin-bottom: 20px; font-size: 14px;">
    <span style="color: #666;">Сортировка:</span>
    <a href="?sort=date_desc&q=<?= urlencode($q) ?>&city=<?= urlencode($city) ?>&price_from=<?= urlencode($price_from) ?>&price_to=<?= urlencode($price_to) ?>&condition=<?= urlencode($condition) ?>" style="color: <?= ($sort == 'date_desc' || $sort == '') ? '#f6851b' : '#666' ?>; text-decoration: none;">Сначала новые</a>
    <a href="?sort=date_asc&q=<?= urlencode($q) ?>&city=<?= urlencode($city) ?>&price_from=<?= urlencode($price_from) ?>&price_to=<?= urlencode($price_to) ?>&condition=<?= urlencode($condition) ?>" style="color: <?= $sort == 'date_asc' ? '#f6851b' : '#666' ?>; text-decoration: none;">Сначала старые</a>
    <a href="?sort=price_asc&q=<?= urlencode($q) ?>&city=<?= urlencode($city) ?>&price_from=<?= urlencode($price_from) ?>&price_to=<?= urlencode($price_to) ?>&condition=<?= urlencode($condition) ?>" style="color: <?= $sort == 'price_asc' ? '#f6851b' : '#666' ?>; text-decoration: none;">Дешёвые сверху</a>
    <a href="?sort=price_desc&q=<?= urlencode($q) ?>&city=<?= urlencode($city) ?>&price_from=<?= urlencode($price_from) ?>&price_to=<?= urlencode($price_to) ?>&condition=<?= urlencode($condition) ?>" style="color: <?= $sort == 'price_desc' ? '#f6851b' : '#666' ?>; text-decoration: none;">Дорогие сверху</a>
</div>

        <?php if (empty($ads)): ?>
            <div class="empty-message">
                <h2>Ничего не найдено</h2>
                <p>Попробуйте изменить запрос или <a href="/?v=<?= time() ?>">сбросить фильтры</a>.</p>
            </div>
        <?php else: ?>
            <div class="ads-grid" id="ads-container">
                <?php foreach ($ads as $ad): ?>
                    <a class="ad-card" href="/ad.php?id=<?= $ad['id'] ?>">
                        <?php if ($ad['main_photo']): ?>
                            <img src="/uploads/<?= h($ad['main_photo']) ?>" alt="<?= h($ad['title']) ?>">
                        <?php else: ?>
                            <div style="width:100%;height:160px;background:#f0f0f0;display:flex;align-items:center;justify-content:center;font-size:40px;color:#ccc;">📷</div>
                        <?php endif; ?>
                        <div class="info">
                            <div class="price"><?= format_price($ad['price']) ?></div>
                            <div class="title"><?= h(mb_strlen($ad['title']) > 50 ? mb_substr($ad['title'], 0, 47) . '...' : $ad['title']) ?></div>
                            <div class="meta">
                                <span><?= h($ad['city']) ?></span>
                                <span><?= date('d.m.Y', strtotime($ad['created_at'])) ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <div id="loading-indicator">Загрузка...</div>
            <div id="end-message">Все объявления просмотрены</div>
        <?php endif; ?>
    </main>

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


    <!-- Бесконечная прокрутка -->
    <script>
    let currentPage = 1;
    let isLoading = false;
    let noMore = false;
    const q = <?= json_encode($q) ?>;
    const city = <?= json_encode($city) ?>;
    const catSlug = <?= json_encode($cat_slug) ?>;
    const currentSort = <?= json_encode($sort) ?>;
const priceFrom = <?= json_encode($price_from) ?>;
const priceTo = <?= json_encode($price_to) ?>;
const conditionFilter = <?= json_encode($condition) ?>;

function buildUrl(page) {
    let url = '/api-ads.php?page=' + page + '&sort=' + encodeURIComponent(currentSort);
    if (q) url += '&q=' + encodeURIComponent(q);
    if (city) url += '&city=' + encodeURIComponent(city);
    if (catSlug) url += '&cat=' + encodeURIComponent(catSlug);
    if (priceFrom) url += '&price_from=' + encodeURIComponent(priceFrom);
    if (priceTo) url += '&price_to=' + encodeURIComponent(priceTo);
    if (conditionFilter) url += '&condition=' + encodeURIComponent(conditionFilter);
    return url;
}

    function loadNextPage() {
        if (isLoading || noMore) return;
        isLoading = true;
        document.getElementById('loading-indicator').style.display = 'block';
        document.getElementById('end-message').style.display = 'none';

        fetch(buildUrl(currentPage + 1))
            .then(response => response.json())
            .then(ads => {
                if (ads.length === 0) {
                    noMore = true;
                    document.getElementById('loading-indicator').style.display = 'none';
                    document.getElementById('end-message').style.display = 'block';
                    return;
                }
                const container = document.getElementById('ads-container');
                ads.forEach(ad => {
                    const card = document.createElement('a');
                    card.href = '/ad.php?id=' + ad.id;
                    card.className = 'ad-card';

                    let imgContent;
                    if (ad.main_photo) {
                        imgContent = '<img src="' + ad.main_photo + '" alt="' + ad.title + '">';
                    } else {
                        imgContent = '<div style="width:100%;height:160px;background:#f0f0f0;display:flex;align-items:center;justify-content:center;font-size:40px;color:#ccc;">📷</div>';
                    }

                    let title = ad.title;
                    if (title.length > 50) title = title.substring(0, 47) + '...';

                    card.innerHTML = imgContent +
                        '<div class="info">' +
                        '<div class="price">' + ad.price + '</div>' +
                        '<div class="title">' + title + '</div>' +
                        '<div class="meta">' +
                        '<span>' + ad.city + '</span>' +
                        '<span>' + ad.created_at + '</span>' +
                        '</div>' +
                        '</div>';

                    container.appendChild(card);
                });
                currentPage++;
                isLoading = false;
                document.getElementById('loading-indicator').style.display = 'none';
            })
            .catch(() => {
                isLoading = false;
                document.getElementById('loading-indicator').style.display = 'none';
            });
    }

    let scrollStarted = false;
    let scrollTimer;
    window.addEventListener('scroll', function() {
        if (!scrollStarted && window.scrollY > 100) {
            scrollStarted = true;
        }
        if (!scrollStarted) return;
        clearTimeout(scrollTimer);
        scrollTimer = setTimeout(function() {
            if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 300) {
                loadNextPage();
            }
        }, 150);
    });
    </script>

</body>
</html>