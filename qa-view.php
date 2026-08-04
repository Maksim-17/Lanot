<?php
require_once __DIR__ . '/config.php';

$id = $_GET['id'] ?? 0;

// Получаем вопрос
$stmt = $pdo->prepare("
    SELECT q.*, u.name AS author_name
    FROM qa_questions q
    JOIN users u ON q.author_id = u.id
    WHERE q.id = ? AND q.status = 'active'
");
$stmt->execute([$id]);
$question = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$question) {
    http_response_code(404);
    echo "<h1>Вопрос не найден</h1>";
    echo "<p><a href='/qa.php'>← Все вопросы</a></p>";
    exit;
}

// Сохранение ответа
$answer_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $answer_text = trim($_POST['answer'] ?? '');
    if (strlen($answer_text) < 10) {
        $answer_error = 'Ответ должен быть не менее 10 символов.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO qa_answers (question_id, author_id, answer) VALUES (?, ?, ?)");
        $stmt->execute([$id, $_SESSION['user_id'], $answer_text]);
        header('Location: /qa-view.php?id=' . $id);
        exit;
    }
}

// Получаем ответы
$stmt = $pdo->prepare("
    SELECT a.*, u.name AS author_name
    FROM qa_answers a
    JOIN users u ON a.author_id = u.id
    WHERE a.question_id = ? AND a.status = 'active'
    ORDER BY a.created_at ASC
");
$stmt->execute([$id]);
$answers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= h($question['title']) ?> — Вопросы сообщества Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= h(mb_strlen($question['question']) > 160 ? mb_substr($question['question'], 0, 157) . '...' : $question['question']) ?>">
    <meta property="og:title" content="<?= h($question['title']) ?> — Lanot">
    <meta property="og:description" content="<?= h(mb_strlen($question['question']) > 160 ? mb_substr($question['question'], 0, 157) . '...' : $question['question']) ?>">
    <meta property="og:image" content="<?= SITE_URL ?>/favicon.ico">
    <meta property="og:url" content="<?= SITE_URL ?>/qa-view.php?id=<?= $id ?>">
    <meta property="og:type" content="article">
    <link rel="canonical" href="<?= SITE_URL ?>/qa-view.php?id=<?= $id ?>">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 800px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { color: #333; margin-top: 0; }
        .question-block { margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #eee; }
        .question-block .meta { color: #999; font-size: 14px; margin-bottom: 10px; }
        .answers h2 { color: #333; margin-bottom: 15px; }
        .answer-item { padding: 15px; margin-bottom: 10px; background: #fafafa; border-radius: 8px; border: 1px solid #eee; }
        .answer-item .meta { color: #999; font-size: 13px; margin-top: 5px; }
        .answer-form { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; }
        .answer-form h2 { color: #333; }
        label { display: block; margin-top: 10px; color: #555; }
        textarea { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        button { padding: 12px 25px; background: #f6851b; color: white; border: none; border-radius: 6px; font-size: 16px; margin-top: 10px; cursor: pointer; }
        .error { color: red; }
        a { color: #f6851b; }
        .breadcrumbs { margin-bottom: 15px; font-size: 14px; color: #888; }
        .breadcrumbs a { color: #888; text-decoration: none; }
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
    <!-- Структурированные данные QAPage -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "QAPage",
      "mainEntity": {
        "@type": "Question",
        "name": "<?= h($question['title']) ?>",
        "text": "<?= h($question['question']) ?>",
        "answerCount": <?= count($answers) ?>,
        "acceptedAnswer": <?php if (!empty($answers)): ?>{
          "@type": "Answer",
          "text": "<?= h($answers[0]['answer']) ?>",
          "dateCreated": "<?= date('c', strtotime($answers[0]['created_at'])) ?>"
        }<?php else: ?>null<?php endif; ?>
      }
    }
    </script>
</head>
<body>
<?php require_once __DIR__ . '/header.php'; ?>

    <div class="container">
        <!-- Хлебные крошки -->
        <div class="breadcrumbs">
            <a href="/?v=<?= time() ?>">Главная</a>
            <a href="/qa.php">Вопросы сообщества</a> →
            <?= h($question['title']) ?>
        </div>

        <div class="question-block">
            <h1><?= h($question['title']) ?></h1>
            <div class="meta">👤 <?= h($question['author_name']) ?> | <?= date('d.m.Y', strtotime($question['created_at'])) ?></div>
            <p><?= nl2br(h($question['question'])) ?></p>
        </div>

        <div class="answers">
            <h2>Ответы (<?= count($answers) ?>)</h2>
            <?php if (empty($answers)): ?>
                <p>Пока нет ответов. Будьте первым, кто ответит!</p>
            <?php else: ?>
                <?php foreach ($answers as $answer): ?>
                    <div class="answer-item">
                        <p><?= nl2br(h($answer['answer'])) ?></p>
                        <div class="meta">👤 <?= h($answer['author_name']) ?> | <?= date('d.m.Y H:i', strtotime($answer['created_at'])) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="answer-form">
                <h2>Ваш ответ</h2>
                <?php if ($answer_error): ?>
                    <div class="error"><?= h($answer_error) ?></div>
                <?php endif; ?>
                <form method="post">
                    <textarea name="answer" rows="4" required placeholder="Напишите ваш ответ..."></textarea>
                    <button type="submit">Отправить ответ</button>
                </form>
            </div>
        <?php else: ?>
            <p style="margin-top: 20px;"><a href="/login.php">Войдите</a>, чтобы ответить на вопрос.</p>
        <?php endif; ?>

        <p style="margin-top: 30px;"><a href="/qa.php">← Все вопросы</a></p>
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
