<?php
require_once __DIR__ . '/config.php';

// Только для авторизованных
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $question = trim($_POST['question'] ?? '');

    if (strlen($title) < 10) {
        $error = 'Заголовок должен быть не менее 10 символов.';
    } elseif (strlen($question) < 20) {
        $error = 'Вопрос должен быть не менее 20 символов.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO qa_questions (author_id, title, question) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $title, $question]);
        $new_id = $pdo->lastInsertId();
        header('Location: /qa-view.php?id=' . $new_id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Задать вопрос — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { color: #333; margin-top: 0; }
        label { display: block; margin-top: 15px; color: #555; }
        input, textarea { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #f6851b; color: white; border: none; border-radius: 6px; font-size: 16px; margin-top: 20px; cursor: pointer; }
        .error { color: red; }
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
</head>
<body>
<?php require_once __DIR__ . '/header.php'; ?>

    <div class="container">
        <h1>Задать вопрос</h1>
        <?php if ($error): ?>
            <div class="error"><?= h($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <label>Заголовок вопроса *</label>
            <input type="text" name="title" required placeholder="Например: Какую коляску выбрать для зимы?">
            <label>Подробно опишите ваш вопрос *</label>
            <textarea name="question" rows="6" required placeholder="Опишите ситуацию, чтобы сообщество могло дать полезный ответ..."></textarea>
            <button type="submit">Опубликовать вопрос</button>
        </form>
        <p style="text-align:center; margin-top:15px;"><a href="/qa.php">← Все вопросы</a></p>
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