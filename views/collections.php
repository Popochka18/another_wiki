<?php
/** Список и управление коллекциями. */
$pageTitle = 'Коллекции';
$collections = $navCollections;
$allPages = Page::all();
?>
<section class="page-head">
    <h1>Коллекции</h1>
    <p class="muted">Тематические подборки летописей. Объединяйте статьи в свитки знаний.</p>
    <button class="btn-primary" id="newCollectionBtn">＋ Новая коллекция</button>
</section>

<div class="card-grid">
    <?php foreach ($collections as $c): ?>
        <div class="collection-card">
            <a class="collection-card-link" href="<?= url('collection', ['slug' => $c['slug']]) ?>">
                <span class="collection-icon"><?= e($c['icon']) ?></span>
                <h3><?= e($c['name']) ?></h3>
                <p><?= e($c['description'] ?: 'Без описания') ?></p>
                <span class="card-meta"><?= count($c['pages']) ?> статей</span>
            </a>
            <div class="collection-card-actions">
                <button class="btn-ghost btn-sm" data-edit-collection='<?= e(json_encode($c, JSON_UNESCAPED_UNICODE)) ?>'>✏️</button>
                <button class="btn-ghost btn-sm btn-danger" data-delete-collection="<?= e($c['slug']) ?>">🗑️</button>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<dialog class="modal" id="collectionModal">
    <form method="dialog" id="collectionForm">
        <h3 class="modal-title">Коллекция</h3>
        <input type="hidden" name="slug" id="colSlug">
        <div class="field-row">
            <label class="field field-icon">Значок<input type="text" name="icon" id="colIcon" value="📜" maxlength="4"></label>
            <label class="field field-grow">Название<input type="text" name="name" id="colName" required></label>
        </div>
        <label class="field">Описание<textarea name="description" id="colDesc" rows="2"></textarea></label>
        <label class="field">Статьи в коллекции
            <select name="pages" id="colPages" multiple size="8">
                <?php foreach ($allPages as $p): ?>
                    <option value="<?= e($p['slug']) ?>"><?= e($p['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <small class="hint">Удерживайте Ctrl/Cmd для выбора нескольких статей.</small>
        <div class="modal-actions">
            <span class="spacer"></span>
            <button type="button" class="btn-ghost" id="colCancel">Отмена</button>
            <button type="submit" class="btn-primary">Сохранить</button>
        </div>
    </form>
</dialog>

<script src="assets/js/collections.js"></script>
