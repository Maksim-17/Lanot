<?php
// menu.php — меню с категориями
// Переменная $categories должна быть определена перед подключением
?>
<div style="background: #fff; padding: 10px 0; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
    <div class="container">
        <nav style="display: flex; gap: 20px; flex-wrap: wrap;">
            <a href="/?v=<?= time() ?>" style="color: #666; font-weight: 500; text-decoration: none;">Главная</a>
            <?php foreach ($categories as $cat): ?>
                <a href="/<?= $cat['slug'] ?>" style="color: #666; font-weight: 500; text-decoration: none;"><?= h($cat['name']) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</div>