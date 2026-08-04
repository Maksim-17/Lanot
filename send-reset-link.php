<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/lib/PHPMailer/SMTP.php';
require_once __DIR__ . '/lib/PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$email = trim($_POST['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die('Некорректный email.');
}

$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if (!$stmt->fetch()) {
    $success = 'Если такой email зарегистрирован, на него отправлена ссылка для восстановления.';
} else {
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
    $stmt->execute([$email]);
    $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$email, $token, $expires_at]);

    $reset_link = SITE_URL . '/reset-password.php?token=' . $token;

    // === Настройки SMTP Mail.ru ===
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.mail.ru';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'dino1786@mail.ru';        // ваш адрес
        $mail->Password   = 'lrEyQrR1EvVTCjnZCsrs';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom('dino1786@mail.ru', 'Lanot');
        $mail->addAddress($email);
        $mail->Subject = "Восстановление пароля на Lanot";
        $mail->Body   = "Здравствуйте!\n\nКто-то (возможно, вы) запросил сброс пароля для вашего аккаунта на сайте Lanot.\n\nЧтобы задать новый пароль, перейдите по ссылке: $reset_link\n\nСсылка действительна в течение 1 часа.\n\nЕсли вы не запрашивали сброс, просто проигнорируйте это письмо.";

        $mail->send();
        $success = 'Ссылка для восстановления отправлена на ваш email. Проверьте папку "Спам", если письмо не пришло.';
    } catch (Exception $e) {
        $success = 'Ошибка отправки: ' . $mail->ErrorInfo;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Восстановление пароля — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 400px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); text-align: center; }
        a { color: #f6851b; }
    </style>
</head>
<body>
<div class="container">
    <p><?= nl2br(h($success)) ?></p>
    <p><a href="/login.php">← Вернуться к входу</a></p>
</div>
</body>
</html>