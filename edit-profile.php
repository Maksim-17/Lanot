<?php
require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Получаем текущие данные пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');

    if ($name === '') {
        $error = 'Имя не может быть пустым.';
    } else {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, city = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $city, $user_id]);
        $success = 'Профиль успешно обновлён.';
        // Обновляем данные для отображения
        $user['name'] = $name;
        $user['phone'] = $phone;
        $user['city'] = $city;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактировать профиль — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 500px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { color: #333; }
        label { display: block; margin-top: 15px; color: #555; }
        input { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #f6851b; color: white; border: none; border-radius: 6px; font-size: 16px; margin-top: 20px; cursor: pointer; }
        .error { color: red; }
        .success { color: green; }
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
        <h1>Редактировать профиль</h1>
        <?php if ($error): ?>
            <div class="error"><?= h($error) ?></div>
        <?php elseif ($success): ?>
            <div class="success"><?= h($success) ?> <a href="/account.php">Вернуться в кабинет</a></div>
        <?php else: ?>
            <form method="post">
                <label>Имя</label>
                <input type="text" name="name" value="<?= h($user['name']) ?>" required>
                <label>Телефон</label>
                <input type="text" name="phone" value="<?= h($user['phone']) ?>">
                <label>Город</label>
                <input type="text" name="city" value="<?= h($user['city']) ?>">
                <button type="submit">Сохранить</button>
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
            <a href="https://vk.ru/club239419742" target="_blank" rel="noopener">Мы ВКонтакте</a> |
            Lanot © <?= date('Y') ?>
        </div>
    </footer>
</body>
</html>