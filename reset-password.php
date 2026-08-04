<?php
require_once __DIR__ . '/config.php';

$token = $_GET['token'] ?? '';
$error = '';

if ($token === '') {
    die('Токен не указан.');
}

// Проверяем токен
$stmt = $pdo->prepare("SELECT email, expires_at FROM password_resets WHERE token = ?");
$stmt->execute([$token]);
$reset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reset || strtotime($reset['expires_at']) < time()) {
    die('Ссылка недействительна или устарела. Запросите восстановление заново.');
}

$email = $reset['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (strlen($password) < 6) {
        $error = 'Пароль должен быть не менее 6 символов.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // Обновляем пароль
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->execute([$hash, $email]);

        // Удаляем использованный токен
        $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
        $stmt->execute([$email]);

        header('Location: /login.php?reset=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Новый пароль — Lanot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; margin: 0; padding: 0; }
        .container { max-width: 400px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        h1 { color: #333; }
        label { display: block; margin-top: 15px; color: #555; }
        input { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #f6851b; color: white; border: none; border-radius: 6px; font-size: 16px; margin-top: 20px; cursor: pointer; }
        .error { color: red; }
        a { color: #f6851b; }
    </style>
</head>
<body>
<div class="container">
    <h1>Новый пароль</h1>
    <?php if ($error): ?>
        <div class="error"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <label>Придумайте новый пароль (минимум 6 символов)</label>
        <input type="password" name="password" required>
        <button type="submit">Сохранить</button>
    </form>
</div>
</body>
</html>