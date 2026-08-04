<?php
require_once __DIR__ . '/config.php';

// Только для авторизованных
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$ad_id = $_GET['id'] ?? 0;
// Удаление фото по запросу
if (isset($_GET['delete_photo'])) {
    $photoId = (int)$_GET['delete_photo'];
    // Проверяем, что фото принадлежит объявлению пользователя
    $stmt = $pdo->prepare("SELECT filename FROM photos WHERE id = ? AND ad_id = ?");
    $stmt->execute([$photoId, $ad_id]);
    $photo = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($photo) {
        // Удаляем файл с диска
        $filepath = __DIR__ . '/uploads/' . $photo['filename'];
        if (file_exists($filepath)) unlink($filepath);
        // Удаляем запись из базы
        $stmt = $pdo->prepare("DELETE FROM photos WHERE id = ?");
        $stmt->execute([$photoId]);
    }
    // Перенаправляем обратно без параметра delete_photo
    header("Location: /edit-ad.php?id=$ad_id");
    exit;
}

// Получаем объявление и проверяем, что оно принадлежит пользователю
$stmt = $pdo->prepare("SELECT * FROM ads WHERE id = ? AND user_id = ?");
$stmt->execute([$ad_id, $user_id]);
$ad = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ad) {
    die("Объявление не найдено или у вас нет прав.");
}

$error = '';
$success = '';

// Список категорий
$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $city = trim($_POST['city'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $meeting_address = trim($_POST['meeting_address'] ?? '');
    // Нормализация: первая буква заглавная, остальные строчные
if ($city !== '') {
    $city = mb_convert_case(mb_strtolower($city, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
}
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $category_id = $_POST['category_id'] ?? null;
    $condition = $_POST['condition'] ?? 'used';

    if ($title === '' || $category_id === '') {
        $error = 'Заполните заголовок и выберите категорию.';
    } else {
        // Обновляем основные поля
$stmt = $pdo->prepare("UPDATE ads SET title=?, description=?, price=?, city=?, region=?, meeting_address=?, phone=?, email=?, category_id=?, item_condition=? WHERE id=? AND user_id=?");
$stmt->execute([$title, $description, $price ?: 0, $city, $region, $meeting_address, $phone, $email, $category_id, $condition, $ad_id, $user_id]);

        // Загрузка новых фотографий
        if (!empty($_FILES['photos']['name'][0])) {
            $upload_dir = __DIR__ . '/uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $main_set = false;
            foreach ($_FILES['photos']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['photos']['error'][$key] === UPLOAD_ERR_OK) {
                    $ext = pathinfo($_FILES['photos']['name'][$key], PATHINFO_EXTENSION);
                    $filename = uniqid('ad_') . '.' . $ext;
                    move_uploaded_file($tmp_name, $upload_dir . $filename);
                    $is_main = !$main_set ? 1 : 0;
                    $stmt = $pdo->prepare("INSERT INTO photos (ad_id, filename, is_main) VALUES (?, ?, ?)");
                    $stmt->execute([$ad_id, $filename, $is_main]);
                    $main_set = true;
                }
            }
        }

        $success = 'Объявление обновлено.';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { color: #333; }
        label { display: block; margin-top: 15px; color: #555; }
        input, select, textarea { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #f6851b; color: white; border: none; border-radius: 6px; font-size: 16px; margin-top: 20px; cursor: pointer; }
        .error { color: red; }
        .success { color: green; }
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
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-right: 5px; padding-left: 5px;">
    <a href="/?v=<?= time() ?>" style="font-size: 28px; font-weight: bold; color: #f6851b; text-decoration: none; margin-left: 40px; margin-top: 10px;">Lanot<span style="color:#333; font-weight:300;">.ru</span></a>
    <div style="font-size: 14px; margin-right: 10px; margin-top: 10px;">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="/post-ad.php" style="color: #666; text-decoration: none;">➕ Подать объявление</a>
            <span style="color: #ccc; margin: 0 10px;">|</span>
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
            <a href="/account.php" style="color: #666; text-decoration: none;">👤 Личный кабинет</a>
            <span style="color: #ccc; margin: 0 10px;">|</span>
            <a href="/?logout=1" style="color: #666; text-decoration: none;">Выйти</a>
        <?php else: ?>
            <a href="/login.php" style="color: #666; text-decoration: none;">Войти</a>
        <?php endif; ?>
    </div>
</div>
<div class="container">
    <h1>Редактировать объявление</h1>
    <?php if ($error): ?>
        <div class="error"><?= h($error) ?></div>
    <?php elseif ($success): ?>
        <div class="success"><?= $success ?> <a href="/account.php">Вернуться</a></div>
    <?php else: ?>
        <form method="post" enctype="multipart/form-data">
            <label>Заголовок *</label>
            <input type="text" name="title" required value="<?= h($ad['title']) ?>">

            <label>Категория *</label>
            <select name="category_id" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $ad['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= h($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label>Состояние</label>
            <select name="condition">
                <option value="used" <?= $ad['item_condition'] == 'used' ? 'selected' : '' ?>>Б/у</option>
                <option value="new" <?= $ad['item_condition'] == 'new' ? 'selected' : '' ?>>Новое</option>
            </select>

            <label>Цена (₽)</label>
            <input type="number" name="price" value="<?= h($ad['price']) ?>">

<label>Населённый пункт (город, деревня)</label>
<input type="text" name="city" value="<?= h($ad['city']) ?>">

<label>Регион / Область (необязательно)</label>
<input type="text" name="region" value="<?= h($ad['region'] ?? '') ?>">
<label>Адрес для встречи (необязательно)</label>
<input type="text" name="meeting_address" value="<?= h($ad['meeting_address'] ?? '') ?>" placeholder="Например: ул. Ленина, д. 5, метро Парк Культуры">

            <label>Телефон</label>
            <input type="text" name="phone" value="<?= h($ad['phone']) ?>">

            <label>Email</label>
            <input type="email" name="email" value="<?= h($ad['email']) ?>">

                        <label>Описание (до 1700 символов)</label>
            <textarea name="description" id="description" maxlength="1700" style="overflow-y:auto; resize:none; min-height:80px;"><?= h($ad['description']) ?></textarea>
<script>
(function() {
    var ta = document.getElementById('description');
    function autoResize() {
        ta.style.height = 'auto';
        ta.style.height = Math.min(ta.scrollHeight, 240) + 'px';
    }
    ta.addEventListener('input', autoResize);
    window.addEventListener('load', autoResize);
})();
</script>

<label>Текущие фотографии (нажмите для удаления)</label>
<div style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 15px;">
    <?php
    // Получаем существующие фото объявления
    $existingPhotos = $pdo->prepare("SELECT id, filename FROM photos WHERE ad_id = ?");
    $existingPhotos->execute([$ad_id]);
    while ($photo = $existingPhotos->fetch(PDO::FETCH_ASSOC)):
    ?>
        <div style="position: relative; width: 100px; height: 100px;">
            <img src="/uploads/<?= h($photo['filename']) ?>" style="width:100%; height:100%; object-fit:cover; border-radius:6px;">
            <a href="?delete_photo=<?= $photo['id'] ?>" 
               onclick="return confirm('Удалить это фото?')"
               style="position: absolute; top: -5px; right: -5px; background: red; color: white; border-radius: 50%; width: 20px; height: 20px; text-align: center; line-height: 18px; text-decoration: none; font-size: 14px;">×</a>
        </div>
    <?php endwhile; ?>
    <?php if (!$existingPhotos->rowCount()): ?>
        <p>Фотографий пока нет.</p>
    <?php endif; ?>
</div>

<label>Добавить новые фото (не обязательно)</label>
<div id="newPhotoPreview" style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 10px;"></div>
<input type="file" name="photos[]" id="newPhotoInput" multiple accept="image/*">
<div id="newPhotoError" style="color: red; font-size: 14px; margin-top: 5px;"></div>

<script>
let newSelectedFiles = [];

document.getElementById('newPhotoInput').addEventListener('change', function(e) {
    const newFiles = Array.from(e.target.files);
    let addedCount = 0;
    
    newFiles.forEach(file => {
        // Проверяем, нет ли уже такого же файла (по имени и размеру)
        const isDuplicate = newSelectedFiles.some(f => f.name === file.name && f.size === file.size);
        if (!isDuplicate) {
            newSelectedFiles.push(file);
            addedCount++;
        }
    });
    
    if (addedCount === 0) {
        document.getElementById('newPhotoError').textContent = 'Этот файл уже добавлен.';
    } else {
        document.getElementById('newPhotoError').textContent = '';
        updateNewPhotoPreview();
    }
    e.target.value = '';
});

function updateNewPhotoPreview() {
    const container = document.getElementById('newPhotoPreview');
    container.innerHTML = '';
    
    newSelectedFiles.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const div = document.createElement('div');
            div.style.position = 'relative';
            div.style.width = '100px';
            div.style.height = '100px';
            
            const img = document.createElement('img');
            img.src = e.target.result;
            img.style.width = '100%';
            img.style.height = '100%';
            img.style.objectFit = 'cover';
            img.style.borderRadius = '6px';
            
            const removeBtn = document.createElement('span');
            removeBtn.innerHTML = '×';
            removeBtn.style.position = 'absolute';
            removeBtn.style.top = '-5px';
            removeBtn.style.right = '-5px';
            removeBtn.style.background = 'red';
            removeBtn.style.color = 'white';
            removeBtn.style.borderRadius = '50%';
            removeBtn.style.width = '20px';
            removeBtn.style.height = '20px';
            removeBtn.style.textAlign = 'center';
            removeBtn.style.lineHeight = '18px';
            removeBtn.style.fontSize = '14px';
            removeBtn.style.cursor = 'pointer';
            removeBtn.onclick = function() {
                newSelectedFiles.splice(index, 1);
                updateNewPhotoPreview();
            };
            
            div.appendChild(img);
            div.appendChild(removeBtn);
            container.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
}

// Перед отправкой формы синхронизируем выбранные файлы с input
document.querySelector('form').addEventListener('submit', function(e) {
    const dt = new DataTransfer();
    newSelectedFiles.forEach(file => dt.items.add(file));
    document.getElementById('newPhotoInput').files = dt.files;
});
</script>

            <button type="submit">Сохранить изменения</button>
        </form>
    <?php endif; ?>
    <p style="text-align:center; margin-top:15px;"><a href="/account.php">← Назад</a></p>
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