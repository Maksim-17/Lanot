<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Политика конфиденциальности — Lanot</title>
    <meta name="description" content="Политика конфиденциальности Lanot: как мы собираем, используем и защищаем ваши данные при регистрации и использовании доски объявлений.">
<meta property="og:title" content="Политика конфиденциальности — Lanot">
<meta property="og:description" content="Политика конфиденциальности Lanot: как мы собираем, используем и защищаем ваши данные.">
<meta property="og:image" content="<?= SITE_URL ?>/favicon.ico">
<meta property="og:url" content="<?= SITE_URL ?>/privacy.php">
<meta property="og:type" content="website">
<link rel="canonical" href="<?= SITE_URL ?>/privacy.php">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 700px; margin: 30px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1, h2 { color: #333; }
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
    <h1>Политика конфиденциальности</h1>
    <p>Последнее обновление: 27 мая 2026 г.</p>

    <h2>1. Какие данные мы собираем</h2>
    <p>При регистрации мы просим указать <strong>email, имя, телефон и город</strong>. Эти данные необходимы для идентификации продавца и связи между покупателем и продавцом. Без email и имени регистрация невозможна. Телефон и город указываются по желанию, но помогают быстрее совершить сделку.</p>

    <h2>2. Как мы используем информацию</h2>
    <p><strong>Email</strong> используется как логин для входа в аккаунт и для отправки уведомлений: восстановление пароля, приветственное письмо, оповещение о новых сообщениях и добавлении в избранное.</p>
    <p><strong>Имя</strong> видно в вашем профиле и рядом с вашими объявлениями, чтобы покупатели знали, с кем общаются.</p>
    <p><strong>Телефон</strong> по умолчанию скрыт. Он становится видимым только тогда, когда заинтересованный покупатель нажимает кнопку <em>«Показать телефон»</em> на странице вашего объявления. Мы никогда не показываем ваш телефон в публичных списках и не передаём его рекламным компаниям.</p>
    <p><strong>Город</strong> отображается в объявлении, чтобы покупатели могли найти товары рядом.</p>

    <h2>3. Форма связи с продавцом</h2>
    <p>Покупатель может написать вам через встроенную форму на сайте, не видя вашего email. Его сообщение будет отправлено на вашу почту, а его email станет вам известен, чтобы вы могли ответить. Эта переписка остаётся между вами и покупателем, мы не читаем эти сообщения.</p>

    <h2>4. Рейтинг и отзывы</h2>
    <p>После сделки покупатель может оставить отзыв о продавце с оценкой и комментарием. Отзыв виден всем посетителям сайта под объявлениями данного продавца. Это помогает формировать доверие.</p>

    <h2>5. Файлы cookie</h2>
    <p>Мы используем сессионные cookie для поддержания вашего входа в систему. Они удаляются при закрытии браузера. Также Яндекс.Метрика использует собственные cookie для анализа посещаемости (обезличенная статистика).</p>

    <h2>6. Передача данных третьим лицам</h2>
    <p>Мы <strong>не продаём, не обмениваем и не передаём</strong> ваши личные данные третьим лицам (рекламным сетям, спам-базам, госорганам без официального запроса), за исключением случаев, предусмотренных законом РФ.</p>

    <h2>7. Безопасность</h2>
    <p>Пароли хранятся в зашифрованном виде. Мы принимаем разумные меры для защиты данных от несанкционированного доступа.</p>

    <h2>8. Ваши права</h2>
    <p>Вы можете в любой момент изменить или удалить свои данные в личном кабинете, а также запросить полное удаление аккаунта, написав нам на <a href="mailto:lanot.help@mail.ru">lanot.help@mail.ru</a>.</p>

    <h2>9. Контакты</h2>
    <p>Если у вас есть вопросы или вы хотите удалить свои данные, напишите нам: <a href="mailto:lanot.help@mail.ru">lanot.help@mail.ru</a></p>

    <p><a href="/?v=<?= time() ?>">← На главную</a></p>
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