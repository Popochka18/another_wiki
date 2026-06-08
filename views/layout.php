<?php /** @var string $content @var array $navCollections @var string $route */ ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? WIKI_NAME) ?> — <?= e(WIKI_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700;900&family=EB+Garamond:ital,wght@0,400;0,600;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body data-route="<?= e($route) ?>">
<div class="parchment-overlay"></div>

<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= url('home') ?>">
            <span class="brand-sigil">✦</span>
            <span class="brand-text">
                <span class="brand-name"><?= e(WIKI_NAME) ?></span>
                <span class="brand-tag"><?= e(WIKI_TAGLINE) ?></span>
            </span>
        </a>

        <form class="search-box" action="index.php" method="get" role="search">
            <input type="hidden" name="r" value="search">
            <input type="search" name="q" placeholder="Искать в хрониках…" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off">
            <button type="submit" aria-label="Искать">🔍</button>
        </form>

        <nav class="top-nav">
            <a href="<?= url('home') ?>" class="<?= ($route ?? '') === 'home' ? 'active' : '' ?>">Карта</a>
            <a href="<?= url('pages') ?>" class="<?= ($route ?? '') === 'pages' ? 'active' : '' ?>">Статьи</a>
            <a href="<?= url('collections') ?>" class="<?= ($route ?? '') === 'collections' ? 'active' : '' ?>">Коллекции</a>
            <a href="<?= url('edit') ?>" class="btn-quill">✒️ Создать</a>
        </nav>
    </div>
</header>

<div class="layout">
    <aside class="sidebar">
        <h3 class="sidebar-title">Коллекции</h3>
        <ul class="collection-list">
            <?php foreach ($navCollections as $col): ?>
                <li>
                    <a href="<?= url('collection', ['slug' => $col['slug']]) ?>">
                        <span class="col-icon"><?= e($col['icon']) ?></span>
                        <?= e($col['name']) ?>
                        <span class="col-count"><?= count($col['pages']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <a class="sidebar-action" href="<?= url('collections') ?>">＋ Управление коллекциями</a>

        <h3 class="sidebar-title">Навигация</h3>
        <ul class="collection-list plain">
            <li><a href="<?= url('home') ?>">🗺️ Интерактивная карта</a></li>
            <li><a href="<?= url('pages') ?>">📚 Все статьи</a></li>
            <li><a href="<?= url('edit') ?>">✒️ Новая статья</a></li>
        </ul>
    </aside>

    <main class="content">
        <?= $content ?>
    </main>
</div>

<footer class="site-footer">
    <p><?= e(WIKI_NAME) ?> — <?= e(WIKI_TAGLINE) ?>. Создано на PHP в час, когда луны сошлись.</p>
</footer>

<script src="assets/js/app.js"></script>
<?php if (in_array(($route ?? ''), ['edit'], true)): ?>
    <script src="assets/js/uploader.js"></script>
    <script src="assets/js/infobox-editor.js"></script>
    <script src="assets/js/editor.js"></script>
<?php endif; ?>
<?php if (($route ?? '') === 'home' || ($route ?? '') === 'map'): ?>
    <script src="assets/js/map.js"></script>
<?php endif; ?>
</body>
</html>
