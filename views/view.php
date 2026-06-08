<?php
/** Просмотр одной статьи вики. */
$slug = (string) ($_GET['slug'] ?? '');
$page = Page::find($slug);

if (!$page) {
    http_response_code(404);
    echo '<div class="empty-state"><h1>Страница не найдена</h1><p>Эта летопись ещё не написана.</p>'
        . '<a class="btn-primary" href="' . url('edit', ['slug' => $slug]) . '">✒️ Создать «' . e($slug) . '»</a></div>';
    return;
}

$pageTitle = $page['title'];
$infobox = Page::decodeInfobox($page);

// Коллекции, в которые входит страница.
$inCollections = array_filter($navCollections, fn($c) => in_array($slug, $c['pages'], true));
?>
<article class="wiki-article theme-<?= e($page['theme']) ?>">
    <div class="article-toolbar">
        <a class="btn-ghost" href="<?= url('edit', ['slug' => $page['slug']]) ?>">✒️ Редактировать</a>
        <button class="btn-ghost btn-danger" data-delete-page="<?= e($page['slug']) ?>">🗑️ Удалить</button>
    </div>

    <header class="article-header">
        <p class="article-kicker"><?= e($infobox['template'] ?? 'Статья') ?></p>
        <h1 class="article-title"><?= e($page['title']) ?></h1>
        <p class="article-dates">Обновлено <?= e(human_date($page['updated_at'])) ?></p>
    </header>

    <div class="article-body">
        <?php if ($infobox): require __DIR__ . '/partials/infobox.php'; endif; ?>
        <div class="article-content">
            <?= $page['content'] ?: '<p class="muted">Эта летопись пока пуста…</p>' ?>
        </div>
    </div>

    <?php if ($inCollections): ?>
        <footer class="article-collections">
            <span>В коллекциях:</span>
            <?php foreach ($inCollections as $c): ?>
                <a class="chip" href="<?= url('collection', ['slug' => $c['slug']]) ?>"><?= e($c['icon']) ?> <?= e($c['name']) ?></a>
            <?php endforeach; ?>
        </footer>
    <?php endif; ?>
</article>

<script>
document.querySelectorAll('[data-delete-page]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
        if (!confirm('Удалить эту страницу безвозвратно?')) return;
        await fetch('?api=delete_page', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ slug: btn.dataset.deletePage })
        });
        location.href = '<?= url('pages') ?>';
    });
});
</script>
