<?php
require_once __DIR__ . '/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email.';
    } elseif (strlen($password) < 6) {
        $error = 'Пароль должен быть не менее 6 символов.';
    } elseif (empty($_POST['agree'])) {
        $error = 'Вы должны принять политику конфиденциальности.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Пользователь с таким email уже зарегистрирован.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (email, password, name, phone, city) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$email, $hash, $name, $phone, $city]);

            // Отправляем приветственное письмо
            require_once __DIR__ . '/mailer.php';
            $subject = "Добро пожаловать на Lanot!";
            $body = "Здравствуйте, " . ($name ?: 'новый пользователь') . "!\n\n"
                  . "Вы успешно зарегистрировались на доске объявлений детских товаров Lanot.\n"
                  . "Теперь вы можете подавать объявления, добавлять товары в избранное и общаться с продавцами.\n\n"
                  . "С уважением,\nКоманда Lanot";
            send_lanot_mail($email, $subject, $body);

            $success = 'Регистрация прошла успешно! Теперь вы можете <a href="/login.php">войти</a>.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 400px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { margin-top: 0; color: #333; }
        label { display: block; margin-top: 15px; color: #555; }
        input[type="text"], input[type="email"], input[type="password"] { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #f6851b; color: white; border: none; border-radius: 6px; font-size: 16px; margin-top: 20px; cursor: pointer; }
        .error { color: red; margin-top: 10px; }
        .success { color: green; margin-top: 10px; }
        a { color: #f6851b; }
        .agree-label { display: flex; align-items: center; gap: 10px; font-size: 14px; margin-top: 15px; }
        .agree-label input[type="checkbox"] { width: auto; margin: 0; }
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
    <h1>Регистрация на Lanot</h1>
    <?php if ($error): ?>
        <div class="error"><?= h($error) ?></div>
    <?php elseif ($success): ?>
        <div class="success"><?= $success ?></div>
    <?php else: ?>
        <form method="post">
            <label>Имя</label>
            <input type="text" name="name" placeholder="Ваше имя">

            <label>Email *</label>
            <input type="email" name="email" required placeholder="example@mail.ru">

            <label>Пароль * (минимум 6 символов)</label>
            <input type="password" name="password" required placeholder="******">

            <label>Телефон</label>
            <input type="text" name="phone" placeholder="+7...">

            <label>Город</label>
            <input type="text" name="city" placeholder="Москва">

            <label class="agree-label">
                <input type="checkbox" name="agree" required>
                Я принимаю <a href="/privacy.php" target="_blank">политику конфиденциальности</a> и даю согласие на обработку персональных данных
            </label>

            <button type="submit">Зарегистрироваться</button>
        </form>
    <?php endif; ?>
    <p style="text-align:center; margin-top:20px;">Уже есть аккаунт? <a href="/login.php">Войти</a></p>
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