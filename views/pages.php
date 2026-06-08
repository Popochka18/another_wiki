<?php
/** Список всех статей. */
$pageTitle = 'Все статьи';
$pages = Page::all();
?>
<section class="page-head">
    <h1>Все статьи</h1>
    <p class="muted">Полный свод летописей Этории — <?= count($pages) ?> записей.</p>
    <a class="btn-primary" href="<?= url('edit') ?>">✒️ Новая статья</a>
</section>

<?php if ($pages): ?>
    <div class="card-grid">
        <?php foreach ($pages as $p): ?>
            <a class="card" href="<?= url('view', ['slug' => $p['slug']]) ?>">
                <h3><?= e($p['title']) ?></h3>
                <p><?= e($p['excerpt'] ?: '…') ?></p>
                <span class="card-meta"><?= e(human_date($p['updated_at'])) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="empty-state"><p>Летописи ещё не написаны.</p></div>
<?php endif; ?>
