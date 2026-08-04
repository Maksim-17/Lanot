<?php
// header.php — общая шапка сайта
?>
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-right: 5px; padding-left: 5px;">
    <a href="/?v=<?= time() ?>" style="font-size: 28px; font-weight: bold; color: #f6851b; text-decoration: none; margin-left: 40px; margin-top: 10px;">Lanot<span style="color:#333; font-weight:300;">.ru</span></a>
    <div style="font-size: 14px; margin-right: 10px; margin-top: 10px;">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="/post-ad.php" style="color: #666; text-decoration: none;">➕ Подать объявление</a>
            <span style="color: #ccc; margin: 0 10px;">|</span>
            <a href="/messages.php" style="color: #666; text-decoration: none;">
                💬 Сообщения
                <?php
                $unread = getUnreadCount($_SESSION['user_id']);
                if ($unread > 0) {
                    echo ' <span style="background: #f6851b; color: white; border-radius: 12px; padding: 2px 8px; font-size: 12px; margin-left: 5px;">' . $unread . '</span>';
                }
                ?>
            </a>
            <span style="color: #ccc; margin: 0 10px;">|</span>
            <a href="/account.php" style="color: #666; text-decoration: none;">👤 Личный кабинет</a>
            <span style="color: #ccc; margin: 0 10px;">|</span>
            <a href="/?logout=1" style="color: #666; text-decoration: none;">Выйти</a>
        <?php else: ?>
            <a href="/login.php" style="color: #666; text-decoration: none;">Войти</a>
        <?php endif; ?>
    </div>
</div>