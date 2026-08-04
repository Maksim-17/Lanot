<?php
// config.php для MySQL
$db_host = 'h416753330.mysql';
$db_name = 'h416753330_BD';
$db_user = 'h416753330_BD';
$db_pass = 'Bigmaks1786';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES utf8mb4");
} catch (PDOException $e) {
    die('Ошибка подключения к базе данных.');
}

define('SITE_NAME', 'Lanot');
define('SITE_URL', 'https://' . $_SERVER['HTTP_HOST']);
define('UPLOAD_DIR', __DIR__ . '/uploads/');

// Email-адреса администраторов
define('ADMIN_EMAILS', ['dino1786@mail.ru']);

// ===== НАСТРОЙКА СЕССИИ (ПРАВИЛЬНЫЙ ПОРЯДОК) =====
if (session_status() === PHP_SESSION_NONE) {
    // 1. Создаём папку для сессий, если её нет (до session_start)
    //$sessionPath = __DIR__ . '/sessions';
    //if (!is_dir($sessionPath)) {
    //    mkdir($sessionPath, 0777, true);
    //}
    //session_save_path($sessionPath);

    // 2. Устанавливаем параметры cookie (до session_start)
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',

    'secure' => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);

    // 3. Задаём имя сессии и стартуем
    session_name('LANOTSESSION');
    session_start();
    session_regenerate_id(true);

    // 4. Отладка (временно)
    file_put_contents(__DIR__ . '/debug_session.log', 
    date('H:i:s') . ' | Session ID: ' . session_id() . 
    ' | User ID: ' . ($_SESSION['user_id'] ?? 'none') . 
    ' | Path: ' . session_save_path() . PHP_EOL, 
    FILE_APPEND);
}

// ===== РЕДИРЕКТ С ГЛАВНОЙ НА ВЕРСИЮ С ПАРАМЕТРОМ =====
//if ($_SERVER['REQUEST_URI'] === '/' || $_SERVER['REQUEST_URI'] === '/index.php') {
//    header('Location: /?v=' . time());
//    exit;
//}

function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function format_price($price) {
    if (!$price) return 'Бесплатно';
    return number_format($price, 0, ',', ' ') . ' ₽';
}

function getUnreadCount($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}