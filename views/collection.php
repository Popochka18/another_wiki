<?php
/** Просмотр одной коллекции. */
$slug = (string) ($_GET['slug'] ?? '');
$collection = Collection::find($slug);

if (!$collection) {
    echo '<div class="empty-state"><h1>Коллекция не найдена</h1>'
        . '<a class="btn-primary" href="' . url('collections') . '">К коллекциям</a></div>';
    return;
}

$pageTitle = $collection['name'];
$pages = [];
foreach ($collection['pages'] as $ps) {
    $p = Page::find($ps);
    if ($p) {
        $pages[] = $p;
    }
}
?>
<section class="collection-hero">
    <span class="collection-hero-icon"><?= e($collection['icon']) ?></span>
    <div>
        <h1><?= e($collection['name']) ?></h1>
        <p class="muted"><?= e($collection['description']) ?></p>
        <span class="card-meta"><?= count($pages) ?> статей в коллекции</span>
    </div>
</section>

<?php if ($pages): ?>
    <div class="card-grid">
        <?php foreach ($pages as $p): ?>
            <a class="card" href="<?= url('view', ['slug' => $p['slug']]) ?>">
                <h3><?= e($p['title']) ?></h3>
                <p><?= e($p['excerpt'] ?: '…') ?></p>
            </a>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <p>В этой коллекции пока нет статей.</p>
        <a class="btn-ghost" href="<?= url('collections') ?>">Добавить статьи</a>
    </div>
<?php endif; ?>
