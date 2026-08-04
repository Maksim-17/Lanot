<?php
require_once __DIR__ . '/config.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Получаем вопросы с количеством ответов
$stmt = $pdo->prepare("
    SELECT q.id, q.title, q.question, q.created_at, u.name AS author_name,
           (SELECT COUNT(*) FROM qa_answers WHERE question_id = q.id AND status = 'active') AS answer_count
    FROM qa_questions q
    JOIN users u ON q.author_id = u.id
    WHERE q.status = 'active'
    ORDER BY q.created_at DESC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute();
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Подсчёт общего количества вопросов для пагинации
$total_stmt = $pdo->query("SELECT COUNT(*) FROM qa_questions WHERE status = 'active'");
$total = $total_stmt->fetchColumn();
$total_pages = ceil($total / $per_page);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вопросы и ответы — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Задайте вопрос сообществу родителей о детских товарах. Получите ответы от реальных пользователей и читайте частые вопросы о площадке Lanot.">
    <meta property="og:title" content="Вопросы и ответы — Lanot">
    <meta property="og:description" content="Задайте вопрос сообществу родителей. Получите ответы от реальных пользователей и читайте частые вопросы о площадке Lanot.">
    <meta property="og:image" content="<?= SITE_URL ?>/favicon.ico">
    <meta property="og:url" content="<?= SITE_URL ?>/qa.php">
    <meta property="og:type" content="website">
    <link rel="canonical" href="<?= SITE_URL ?>/qa.php">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 800px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1, h2 { color: #333; }
        h1 { margin-top: 0; }
        .qa-item { border-bottom: 1px solid #eee; padding: 18px 0; }
        .qa-item:last-child { border-bottom: none; }
        .qa-item h2 { margin: 0 0 5px; font-size: 18px; }
        .qa-item h2 a { color: #f6851b; text-decoration: none; }
        .qa-item .preview { color: #555; font-size: 14px; margin: 5px 0; }
        .qa-item .meta { color: #999; font-size: 13px; }
        .btn { display: inline-block; padding: 10px 20px; background: #f6851b; color: #fff; border-radius: 6px; text-decoration: none; margin-bottom: 20px; }
        .pagination { display: flex; gap: 10px; margin-top: 20px; }
        .pagination a, .pagination span { padding: 8px 14px; background: #fff; border: 1px solid #ddd; border-radius: 6px; color: #333; text-decoration: none; }
        .pagination .current { background: #f6851b; color: #fff; border-color: #f6851b; }
        .empty-message { text-align: center; padding: 40px 0; color: #888; }
        a { color: #f6851b; }
        /* Стили для FAQ (аккордеон) */
        .faq-section { margin-top: 40px; padding-top: 30px; border-top: 2px solid #f6851b; }
        .faq-item { border-bottom: 1px solid #eee; }
        .faq-question { padding: 18px 0; cursor: pointer; font-size: 18px; color: #333; position: relative; padding-right: 40px; user-select: none; }
        .faq-question::after { content: '+'; position: absolute; right: 10px; top: 50%; transform: translateY(-50%); font-size: 24px; color: #f6851b; }
        .faq-question.open::after { content: '−'; }
        .faq-answer { max-height: 0; overflow: hidden; transition: max-height 0.3s ease; padding: 0; color: #555; line-height: 1.6; }
        .faq-answer.open { max-height: 800px; padding-bottom: 18px; }
        .faq-answer ul, .faq-answer ol { margin: 10px 0; padding-left: 20px; }
        .faq-answer li { margin-bottom: 5px; }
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
        <!-- ====== РАЗДЕЛ 1: ВОПРОСЫ СООБЩЕСТВА ====== -->
        <h1>Вопросы сообщества</h1>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="/qa-ask.php" class="btn">Задать вопрос</a>
        <?php else: ?>
            <p><a href="/login.php">Войдите</a>, чтобы задать вопрос.</p>
        <?php endif; ?>

        <?php if (empty($questions)): ?>
            <div class="empty-message">
                <h2>Вопросов пока нет</h2>
                <p>Станьте первым, кто задаст вопрос сообществу!</p>
            </div>
        <?php else: ?>
            <?php foreach ($questions as $q): ?>
                <div class="qa-item">
                    <h2><a href="/qa-view.php?id=<?= $q['id'] ?>"><?= h($q['title']) ?></a></h2>
                    <div class="preview"><?= h(mb_strlen($q['question']) > 120 ? mb_substr($q['question'], 0, 117) . '...' : $q['question']) ?></div>
                    <div class="meta">
                        👤 <?= h($q['author_name']) ?> | <?= date('d.m.Y', strtotime($q['created_at'])) ?> | 💬 <?= $q['answer_count'] ?> ответов
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- ====== РАЗДЕЛ 2: ЧАСТЫЕ ВОПРОСЫ (FAQ) ====== -->
        <div class="faq-section">
            <h2>Частые вопросы</h2>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">Как подать объявление?</div>
                <div class="faq-answer">
                    <p>Чтобы подать объявление на Lanot, выполните несколько простых шагов:</p>
                    <ol>
                        <li><strong>Зарегистрируйтесь</strong> или <strong>войдите</strong> в свой аккаунт (кнопка «Войти» в правом верхнем углу).</li>
                        <li>Нажмите кнопку <a href="/post-ad.php">«Подать объявление»</a> — она доступна в личном кабинете и в верхней навигации для авторизованных пользователей.</li>
                        <li>Заполните все поля:
                            <ul>
                                <li><strong>Заголовок</strong> — напишите, что именно продаёте, например: «Коляска-трость Maclaren, состояние отличное».</li>
                                <li><strong>Категорию</strong> — выберите из списка (коляски, игрушки, одежда и т.д.).</li>
                                <li><strong>Цену</strong> — укажите в рублях. Если отдаёте даром, поставьте 0.</li>
                                <li><strong>Город и регион</strong> — чтобы покупатели могли найти ваш товар.</li>
                                <li><strong>Описание</strong> — подробно опишите товар, его состояние и причину продажи.</li>
                            </ul>
                        </li>
                        <li>Загрузите <strong>до 5 фотографий</strong> — это увеличит шансы на быструю продажу в несколько раз.</li>
                        <li>Нажмите <strong>«Опубликовать»</strong> — объявление сразу появится на сайте и будет доступно всем посетителям.</li>
                    </ol>
                    <p>Вы всегда можете отредактировать или удалить объявление в Личном кабинете.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">Как написать продавцу?</div>
                <div class="faq-answer">
                    <p>На странице любого объявления есть два способа связаться с продавцом:</p>
                    <ol>
                        <li><strong>Кнопка «✉️ Написать продавцу»</strong> — открывает форму, где вы указываете своё имя, email и текст сообщения. Письмо будет отправлено продавцу на почту. Этот способ доступен всем, даже без регистрации.</li>
                        <li><strong>Кнопка «💬 Чат с продавцом»</strong> — открывает встроенный чат на сайте. Сообщения приходят мгновенно, вся история сохраняется. Этот способ доступен только авторизованным пользователям.</li>
                    </ol>
                    <p>Также вы можете нажать <strong>«👁️ Показать телефон»</strong>, чтобы позвонить продавцу напрямую.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">Как удалить или отредактировать объявление?</div>
                <div class="faq-answer">
                    <p>Все ваши объявления находятся в <a href="/account.php">Личном кабинете</a> в разделе «Мои объявления».</p>
                    <ul>
                        <li><strong>Чтобы отредактировать:</strong> нажмите иконку ✏️ (карандаш) рядом с объявлением. Вы сможете изменить заголовок, описание, цену, фото и другие параметры. После сохранения изменения сразу отобразятся на сайте.</li>
                        <li><strong>Чтобы удалить:</strong> нажмите иконку 🗑️ (корзина). Объявление переместится в архив «Удалённые объявления» внизу Личного кабинета.</li>
                        <li><strong>Чтобы восстановить:</strong> в разделе «🗑️ Удалённые объявления» нажмите ↩️ (восстановить) — объявление снова станет активным.</li>
                        <li><strong>Чтобы удалить навсегда:</strong> там же нажмите ❌ (удалить навсегда) — объявление будет полностью удалено без возможности восстановления.</li>
                    </ul>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">Безопасно ли покупать на Lanot?</div>
                <div class="faq-answer">
                    <p>Lanot — это площадка, где продавцы и покупатели договариваются напрямую. Мы не участвуем в расчётах и не храним платёжные данные.</p>
                    <p><strong>Рекомендации по безопасности:</strong></p>
                    <ul>
                        <li>Общайтесь через встроенный чат — так у вас останется история переписки.</li>
                        <li>Если забираете товар лично, выбирайте людные места (торговый центр, метро).</li>
                        <li>При доставке в другой город можно договориться о частичной предоплате или использовать услуги Почты России наложенным платежом.</li>
                        <li>Проверяйте товар при получении — убедитесь, что он соответствует описанию и фото.</li>
                        <li>Не переводите полную предоплату незнакомым людям, если не уверены в их надёжности.</li>
                    </ul>
                    <p>При возникновении спорных ситуаций вы всегда можете написать нам на <a href="mailto:lanot.help@mail.ru">lanot.help@mail.ru</a> — мы поможем разобраться.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">Как восстановить пароль?</div>
                <div class="faq-answer">
                    <p>Если вы забыли пароль от своего аккаунта:</p>
                    <ol>
                        <li>На странице входа нажмите ссылку <a href="/forgot-password.php">«Забыли пароль?»</a>.</li>
                        <li>Введите email, который вы использовали при регистрации.</li>
                        <li>Мы отправим на этот адрес письмо со ссылкой для сброса пароля. Ссылка действительна в течение 1 часа.</li>
                        <li>Перейдите по ссылке из письма, задайте новый пароль (минимум 6 символов).</li>
                        <li>Войдите с новым паролем.</li>
                    </ol>
                    <p>Если письмо не пришло, проверьте папку «Спам» или повторите запрос. Если проблема сохраняется, напишите нам на <a href="mailto:lanot.help@mail.ru">lanot.help@mail.ru</a>.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">Как изменить свой профиль (имя, телефон, город)?</div>
                <div class="faq-answer">
                    <p>Вы можете в любой момент обновить свои контактные данные:</p>
                    <ol>
                        <li>Зайдите в <a href="/account.php">Личный кабинет</a>.</li>
                        <li>Нажмите ссылку <strong>«✏️ Редактировать профиль»</strong> (находится под вашим именем и телефоном).</li>
                        <li>Измените нужные поля: имя, телефон, город.</li>
                        <li>Нажмите «Сохранить».</li>
                    </ol>
                    <p>Обратите внимание: email изменить нельзя, так как он используется как логин для входа в аккаунт. Если вам нужно сменить email, зарегистрируйте новый аккаунт.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">Что делать, если не видны объявления?</div>
                <div class="faq-answer">
                    <p>Если вы открыли категорию, но объявления не отображаются, возможные причины и решения:</p>
                    <ul>
                        <li><strong>Включён блокировщик рекламы.</strong> Отключите его в настройках браузера для сайта lanot.ru и обновите страницу.</li>
                        <li><strong>Режим экономии трафика (Opera Turbo, Яндекс.Турбо).</strong> Отключите этот режим в настройках браузера.</li>
                        <li><strong>Устаревший кэш браузера.</strong> Очистите кэш и cookies для сайта lanot.ru или откройте страницу в режиме инкогнито.</li>
                        <li><strong>Медленное интернет-соединение.</strong> Подождите несколько секунд — объявления подгружаются динамически.</li>
                    </ul>
                    <p>Если ничего не помогло, попробуйте открыть сайт в другом браузере или напишите нам на <a href="mailto:lanot.help@mail.ru">lanot.help@mail.ru</a>.</p>
                </div>
            </div>
        </div>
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
        function toggleFAQ(element) {
            element.classList.toggle('open');
            element.nextElementSibling.classList.toggle('open');
        }
    </script>
</body>
</html>