<?php
/** Результаты поиска. */
$q = trim((string) ($_GET['q'] ?? ''));
$pageTitle = 'Поиск: ' . $q;
$results = $q !== '' ? Page::search($q) : [];
?>
<section class="page-head">
    <h1>Поиск</h1>
    <p class="muted">
        <?php if ($q === ''): ?>Введите запрос в строке поиска.
        <?php else: ?>По запросу «<?= e($q) ?>» найдено <?= count($results) ?> записей.<?php endif; ?>
    </p>
</section>

<?php if ($results): ?>
    <div class="card-grid">
        <?php foreach ($results as $r): ?>
            <a class="card" href="<?= url('view', ['slug' => $r['slug']]) ?>">
                <h3><?= e($r['title']) ?></h3>
                <p><?= e($r['excerpt'] ?: '…') ?></p>
            </a>
        <?php endforeach; ?>
    </div>
<?php elseif ($q !== ''): ?>
    <div class="empty-state">
        <p>Ничего не найдено.</p>
        <a class="btn-primary" href="<?= url('edit') ?>">✒️ Создать статью «<?= e($q) ?>»</a>
    </div>
<?php endif; ?>
