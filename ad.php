<?php
require_once __DIR__ . '/config.php';

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug, u.name AS seller_name
    FROM ads a
    LEFT JOIN categories c ON a.category_id = c.id
    LEFT JOIN users u ON a.user_id = u.id
    WHERE a.id = ? AND a.status = 'active'
");
$stmt->execute([$id]);
$ad = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ad) {
    http_response_code(404);
    echo "<h1>Объявление не найдено</h1>";
    exit;
}
$seller_id = $ad['user_id'];

// Запись просмотра
$viewer_hash = md5($_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT']);
$stmt = $pdo->prepare("INSERT IGNORE INTO ad_views (ad_id, viewer_hash, view_date) VALUES (?, ?, CURDATE())");
$stmt->execute([$id, $viewer_hash]);

// Проверяем, в избранном ли у текущего пользователя
$is_favorite = false;
if (isset($_SESSION['user_id'])) {
    $favStmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND ad_id = ?");
    $favStmt->execute([$_SESSION['user_id'], $id]);
    $is_favorite = (bool) $favStmt->fetch();
}

// Фотографии
$photos = $pdo->prepare("SELECT filename FROM photos WHERE ad_id = ? ORDER BY is_main DESC");
$photos->execute([$id]);
$photos = $photos->fetchAll(PDO::FETCH_COLUMN);

// Подготовка данных для микроразметки
$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $ad['title'],
    'description' => $ad['description'] ?: $ad['title'],
    'sku' => 'AD' . $ad['id'],
    'review' => [],
    'offers' => [
        '@type' => 'Offer',
        'price' => (float)$ad['price'],
        'priceCurrency' => 'RUB',
        'availability' => 'https://schema.org/InStock',
        'itemCondition' => $ad['item_condition'] === 'new' ? 'https://schema.org/NewCondition' : 'https://schema.org/UsedCondition',
        'shippingDetails' => [
            '@type' => 'OfferShippingDetails',
            'shippingRate' => [
                '@type' => 'MonetaryAmount',
                'value' => '0',
                'currency' => 'RUB'
            ]
        ],
        'hasMerchantReturnPolicy' => [
            '@type' => 'MerchantReturnPolicy',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow'
        ],
        'availableAtOrFrom' => [
            '@type' => 'Place',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $ad['city']
            ]
        ]
    ]
];

// Добавляем изображения, если есть
if (!empty($photos)) {
    $schema['image'] = [];
    foreach ($photos as $photo) {
        $schema['image'][] = SITE_URL . '/uploads/' . $photo;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= h($ad['title']) ?> — Lanot</title>
    <meta name="description" content="<?= h(mb_strlen($ad['description']) > 160 ? mb_substr(strip_tags($ad['description']), 0, 157) . '...' : strip_tags($ad['description'])) ?>">
    <meta property="og:title" content="<?= h($ad['title']) ?> — Lanot">
<meta property="og:description" content="<?= h(mb_strlen($ad['description']) > 160 ? mb_substr(strip_tags($ad['description']), 0, 157) . '...' : strip_tags($ad['description'])) ?>">
<meta property="og:image" content="<?= !empty($photos[0]) ? SITE_URL . '/uploads/' . $photos[0] : SITE_URL . '/favicon.ico' ?>">
<meta property="og:url" content="<?= SITE_URL ?>/ad.php?id=<?= $id ?>">
<meta property="og:type" content="product">
<link rel="canonical" href="<?= SITE_URL ?>/ad.php?id=<?= $id ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Микроразметка Schema.org -->
    <script type="application/ld+json">
        <?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
    </script>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 800px; margin: 30px auto; background: #fff; padding: 25px 25px 35px 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); position: relative; }
        .photos { display: flex; gap: 10px; overflow-x: auto; margin-bottom: 20px; }
.description { max-height: 300px; overflow-y: auto; padding-right: 10px; padding-bottom: 15px; }
        .photos img { max-height: 300px; border-radius: 8px; cursor: pointer; transition: opacity 0.2s; }
.photos img:hover { opacity: 0.9; }
        .price { font-size: 24px; font-weight: bold; color: #f6851b; }
        .meta { color: #888; margin: 10px 0; }
        .seller { margin-top: 20px; padding: 15px; background: #fafafa; border-radius: 8px; }
        .btn { display: inline-block; padding: 12px 25px; background: #f6851b; color: #fff; border-radius: 6px; text-decoration: none; cursor: pointer; border: none; font-size: 16px; }
        .favorite-btn { position: absolute; top: 20px; right: 20px; font-size: 28px; background: none; border: none; cursor: pointer; text-decoration: none; }
        .breadcrumbs { margin-bottom: 15px; font-size: 14px; color: #888; }
        .breadcrumbs a { color: #888; }
                .leaflet-control-attribution { display: none !important; }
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
    <!-- Хлебные крошки -->
    <div class="breadcrumbs">
        <a href="/?v=<?= time() ?>">Главная</a>
        <a href="/<?= h($ad['category_slug']) ?>"><?= h($ad['category_name']) ?></a> →
        <?= h($ad['title']) ?>
    </div>

    <!-- Кнопка избранного -->
    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="/favorite.php?ad_id=<?= $ad['id'] ?>" class="favorite-btn" title="<?= $is_favorite ? 'Убрать из избранного' : 'Добавить в избранное' ?>">
            <?= $is_favorite ? '❤️' : '🤍' ?>
        </a>
    <?php else: ?>
        <a href="/login.php" class="favorite-btn" title="Войдите, чтобы добавить в избранное">🤍</a>
    <?php endif; ?>

    <h1><?= h($ad['title']) ?></h1>
    <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $seller_id): ?>
    <div style="background:#fffbe6; border: 1px solid #f6851b; border-radius:6px; padding: 5px 10px; display: inline-block; margin-bottom: 10px; font-size: 14px; color: #f6851b;">
        🏠 Это ваше объявление
    </div>
<?php endif; ?>
    <div class="photos">
        <?php if ($photos): ?>
            <?php $photoIndex = 0; ?>
            <?php foreach ($photos as $photo): ?>
                <img src="/uploads/<?= h($photo) ?>" alt="Фото" onclick="openViewer(<?= $photoIndex ?>)">
                <?php $photoIndex++; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="width:300px;height:200px;background:#eee;display:flex;align-items:center;justify-content:center;font-size:40px;color:#ccc;">📷</div>
        <?php endif; ?>
    </div>

    <div class="price"><?= format_price($ad['price']) ?></div>
    <!-- Кнопки «Поделиться» -->
<div style="display: flex; gap: 10px; margin: 15px 0; align-items: center;">
    <span style="color: #666;">Поделиться:</span>
    <a href="https://vk.com/share.php?url=<?= urlencode(SITE_URL . '/ad.php?id=' . $ad['id']) ?>&title=<?= urlencode($ad['title']) ?>" target="_blank" rel="noopener" title="ВКонтакте" style="background: #0077FF; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none;">VK</a>
    <a href="https://t.me/share/url?url=<?= urlencode(SITE_URL . '/ad.php?id=' . $ad['id']) ?>&text=<?= urlencode($ad['title']) ?>" target="_blank" rel="noopener" title="Telegram" style="background: #0088cc; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none;">Telegram</a>
    <a href="https://wa.me/?text=<?= urlencode($ad['title'] . ' ' . SITE_URL . '/ad.php?id=' . $ad['id']) ?>" target="_blank" rel="noopener" title="WhatsApp" style="background: #25D366; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none;">WhatsApp</a>
</div>
    <div class="meta">
        <?= h($ad['city']) ?><?= !empty($ad['region']) ? ', ' . h($ad['region']) : '' ?> | <?= h($ad['item_condition'] === 'new' ? 'Новое' : 'Б/у') ?> |
        Категория: <?= h($ad['category_name']) ?> | Опубликовано: <?= date('d.m.Y', strtotime($ad['created_at'])) ?>
    </div>
<?php
$map_address = !empty($ad['city']) ? $ad['city'] . (!empty($ad['region']) ? ', ' . $ad['region'] : '') : '';
if (!empty($map_address)):
?>
<div style="margin: 15px 0;">
    <strong>📍 Место встречи:</strong> <?= h($map_address) ?>
    <div id="meeting-map" style="width:100%; height:200px; border-radius:8px; margin-top:5px; cursor:pointer;" title="Нажмите, чтобы раскрыть карту"></div>
</div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function() {
    var address = <?= json_encode($map_address) ?>;
    var mapContainer = document.getElementById('meeting-map');
    var map = L.map(mapContainer, { zoomControl: true }).setView([55.751244, 37.618423], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: ''
    }).addTo(map);

    fetch('https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(address))
        .then(function(response) { return response.json(); })
        .then(function(data) {
            if (data.length > 0) {
                var lat = parseFloat(data[0].lat);
                var lon = parseFloat(data[0].lon);
                map.setView([lat, lon], 15);
                L.marker([lat, lon]).addTo(map);
            }
        });

    var fullScreen = document.createElement('div');
    fullScreen.style.display = 'none';
    fullScreen.style.position = 'fixed';
    fullScreen.style.top = '0';
    fullScreen.style.left = '0';
    fullScreen.style.width = '100%';
    fullScreen.style.height = '100%';
    fullScreen.style.zIndex = '9999';
    fullScreen.style.background = 'rgba(0,0,0,0.9)';
    fullScreen.innerHTML = '<div id="full-map" style="width:90%; height:80%; margin:5% auto; border-radius:8px;"></div><span style="position:absolute; top:15px; right:25px; color:#fff; font-size:40px; cursor:pointer;">&times;</span>';
    document.body.appendChild(fullScreen);

    mapContainer.addEventListener('click', function() {
        fullScreen.style.display = 'block';
        var fullMap = L.map('full-map').setView(map.getCenter(), map.getZoom());
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: ''
        }).addTo(fullMap);
        if (map._markers && map._markers.length > 0) {
            L.marker(map._markers[0].getLatLng()).addTo(fullMap);
        }
        setTimeout(function() { fullMap.invalidateSize(); }, 100);
    });

    fullScreen.querySelector('span').addEventListener('click', function() {
        fullScreen.style.display = 'none';
    });
})();
</script>
<?php endif; ?>
    <div class="description"><?= nl2br(h($ad['description'])) ?></div>
<!-- Средний рейтинг продавца -->
<?php
$seller_id = $ad['user_id'];
$rev_stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM reviews WHERE seller_id = ?");
$rev_stmt->execute([$seller_id]);
$rev_data = $rev_stmt->fetch(PDO::FETCH_ASSOC);
$avg_rating = $rev_data['avg_rating'] !== null ? round($rev_data['avg_rating'], 1) : 0;
$count_reviews = $rev_data['count'];
?>
<div style="margin: 15px 0; padding: 10px; background:#fffbe6; border-radius:8px;">
    <strong>Рейтинг продавца:</strong>
    <?php if ($count_reviews > 0): ?>
        <?= str_repeat('⭐', (int)$avg_rating) ?> <?= $avg_rating ?> (<?= $count_reviews ?> отзывов)
    <?php else: ?>
        Пока нет отзывов.
    <?php endif; ?>
</div>

<!-- Форма для отзыва (только для авторизованных, не продавец) -->
<?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $seller_id): ?>
    <?php
    // Проверим, оставлял ли уже отзыв
    $has_review = false;
    $chk = $pdo->prepare("SELECT id FROM reviews WHERE ad_id = ? AND reviewer_id = ?");
    $chk->execute([$ad['id'], $_SESSION['user_id']]);
    if ($chk->fetch()) $has_review = true;
    ?>
    <?php if (!$has_review): ?>
        <details style="margin-top:15px;">
            <summary style="cursor:pointer; color:#f6851b;">Оставить отзыв</summary>
            <form method="post" action="/review.php" style="margin-top:10px;">
                <input type="hidden" name="ad_id" value="<?= $ad['id'] ?>">
                <label>Оценка:</label>
                <select name="rating" required>
                    <option value="5">5 – Отлично</option>
                    <option value="4">4 – Хорошо</option>
                    <option value="3">3 – Нормально</option>
                    <option value="2">2 – Плохо</option>
                    <option value="1">1 – Ужасно</option>
                </select>
                <label>Комментарий:</label>
                <textarea name="comment" rows="3" style="width:100%;"></textarea>
                <button type="submit" class="btn" style="margin-top:10px;">Отправить</button>
            </form>
            <p style="font-size: 12px; color: #888; margin-top: 5px;">Отзыв будет привязан к модели товара «<?= h($ad['title']) ?>» и поможет другим покупателям.</p>
        </details>
    <?php else: ?>
        <p style="color:green;">✅ Вы уже оставили отзыв.</p>
    <?php endif; ?>
<?php elseif (!isset($_SESSION['user_id'])): ?>
    <p><a href="/login.php">Войдите</a>, чтобы оставить отзыв.</p>
<?php endif; ?>
<!-- Отзывы о товаре -->
<?php
$product_reviews = $pdo->prepare("SELECT r.*, u.name AS reviewer_name FROM reviews r JOIN users u ON r.reviewer_id = u.id WHERE r.product_name = ? AND r.status = 'active' ORDER BY r.created_at DESC");
$product_reviews->execute([$ad['title']]);
$product_reviews = $product_reviews->fetchAll(PDO::FETCH_ASSOC);
?>
<?php if (!empty($product_reviews)): ?>
<div style="margin: 15px 0; padding: 10px; background:#f0f8ff; border-radius:8px;">
    <strong>📝 Отзывы о товаре «<?= h($ad['title']) ?>» (<?= count($product_reviews) ?>):</strong>
    <?php foreach ($product_reviews as $prev): ?>
        <div style="margin-top: 10px; padding: 10px; background:#fff; border-radius:6px; border: 1px solid #eee;">
            <strong><?= h($prev['reviewer_name']) ?></strong> — <?= str_repeat('⭐', $prev['rating']) ?>
            <p style="margin: 5px 0 0;"><?= nl2br(h($prev['comment'])) ?></p>
            <small style="color:#999;"><?= date('d.m.Y H:i', strtotime($prev['created_at'])) ?></small>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
    <div class="seller">
        <strong>Продавец:</strong> <?= h($ad['seller_name'] ?? 'Пользователь') ?><br>
        <button onclick="showPhone()" class="btn">👁️ Показать телефон</button>
<?php if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $seller_id): ?>
<p>
    <a href="/send-message.php?ad_id=<?= $ad['id'] ?>" class="btn" style="background:#4CAF50;">✉️ Написать продавцу</a>
    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="/chat.php?ad_id=<?= $ad['id'] ?>" class="btn" style="background:#2196F3;">💬 Чат с продавцом</a>
    <?php endif; ?>
</p>
<?php endif; ?>
        <span id="phone" style="display:none; margin-left:10px; font-weight:bold;"><?= h($ad['phone']) ?></span>
    </div>

    <p style="margin-top:20px;"><a href="/?v=<?= time() ?>">← На главную</a></p>
    <!-- Просмотрщик изображений -->
<div id="photoViewer" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:9999; align-items:center; justify-content:center; flex-direction:column;">
    <span onclick="closeViewer()" style="position:absolute; top:20px; right:30px; color:#fff; font-size:40px; cursor:pointer;">&times;</span>
    <button onclick="prevPhoto()" style="position:absolute; left:20px; top:50%; transform:translateY(-50%); background:rgba(255,255,255,0.3); border:none; color:#fff; font-size:36px; padding:10px 15px; cursor:pointer; border-radius:6px;">&#10094;</button>
    <img id="viewerImage" src="" style="max-width:90%; max-height:80vh; border-radius:8px;">
    <button onclick="nextPhoto()" style="position:absolute; right:20px; top:50%; transform:translateY(-50%); background:rgba(255,255,255,0.3); border:none; color:#fff; font-size:36px; padding:10px 15px; cursor:pointer; border-radius:6px;">&#10095;</button>
</div>

<script>
const allPhotos = <?= json_encode(array_map(function($p) { return '/uploads/' . $p; }, $photos)) ?>;
let currentIndex = 0;

function openViewer(index) {
    currentIndex = index;
    document.getElementById('viewerImage').src = allPhotos[currentIndex];
    document.getElementById('photoViewer').style.display = 'flex';
}

function closeViewer() {
    document.getElementById('photoViewer').style.display = 'none';
}

function prevPhoto() {
    if (allPhotos.length <= 1) return;
    currentIndex = (currentIndex - 1 + allPhotos.length) % allPhotos.length;
    document.getElementById('viewerImage').src = allPhotos[currentIndex];
}

function nextPhoto() {
    if (allPhotos.length <= 1) return;
    currentIndex = (currentIndex + 1) % allPhotos.length;
    document.getElementById('viewerImage').src = allPhotos[currentIndex];
}

// Закрытие по клику на фон
document.getElementById('photoViewer').addEventListener('click', function(e) {
    if (e.target === this) closeViewer();
});
</script>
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
    function showPhone() {
        document.getElementById('phone').style.display = 'inline';
    }
</script>
</body>
</html>