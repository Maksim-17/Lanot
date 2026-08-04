<?php
// mailer.php — единая отправка писем через SMTP Mail.ru
require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/lib/PHPMailer/SMTP.php';
require_once __DIR__ . '/lib/PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_lanot_mail($to, $subject, $body, $fromEmail = 'dino1786@mail.ru', $fromName = 'Lanot') {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.mail.ru';
        $mail->SMTPAuth   = true;
        $mail->setFrom('dino1786@mail.ru', 'Lanot');
        $mail->Password   = 'lrEyQrR1EvVTCjnZCsrs';
if (!getenv('SMTP_PASS')) {
    error_log('SMTP_PASS не задан');
}
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // При желании можно записать ошибку в лог, но пользователю не показываем
        return false;
    }
}