<?php
/** Визуальный редактор статьи: WYSIWYG + редактор инфобокса + импорт изображений. */
$slug = (string) ($_GET['slug'] ?? '');
$page = $slug !== '' ? Page::find($slug) : null;

$pageTitle = $page ? 'Редактирование: ' . $page['title'] : 'Новая статья';
$infobox = $page ? Page::decodeInfobox($page) : null;
$themes = page_themes();
$templates = infobox_templates();

$initial = [
    'slug'    => $page['slug'] ?? '',
    'title'   => $page['title'] ?? '',
    'content' => $page['content'] ?? '',
    'theme'   => $page['theme'] ?? 'parchment',
    'infobox' => $infobox,
];
?>
<div class="editor-page" id="editorRoot"
     data-initial='<?= e(json_encode($initial, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>

    <div class="editor-head">
        <input type="text" id="pageTitle" class="title-input" placeholder="Название статьи…"
               value="<?= e($initial['title']) ?>">
        <div class="editor-head-actions">
            <select id="pageTheme" class="theme-select" title="Оформление страницы">
                <?php foreach ($themes as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $initial['theme'] === $key ? 'selected' : '' ?>>🎨 <?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="save-status" id="saveStatus"></span>
            <button class="btn-primary" id="saveBtn">💾 Сохранить</button>
        </div>
    </div>

    <div class="editor-grid">
        <!-- Колонка визуального редактора -->
        <div class="editor-main theme-<?= e($initial['theme']) ?>" id="editorMain">
            <div class="wysiwyg-toolbar" id="wysiwygToolbar">
                <button type="button" data-cmd="formatBlock" data-val="h2" title="Заголовок">H2</button>
                <button type="button" data-cmd="formatBlock" data-val="h3" title="Подзаголовок">H3</button>
                <button type="button" data-cmd="formatBlock" data-val="p" title="Абзац">¶</button>
                <span class="tb-sep"></span>
                <button type="button" data-cmd="bold" title="Жирный"><b>B</b></button>
                <button type="button" data-cmd="italic" title="Курсив"><i>I</i></button>
                <button type="button" data-cmd="underline" title="Подчёркнутый"><u>U</u></button>
                <button type="button" data-cmd="strikeThrough" title="Зачёркнутый"><s>S</s></button>
                <span class="tb-sep"></span>
                <button type="button" data-cmd="insertUnorderedList" title="Маркированный список">• ☰</button>
                <button type="button" data-cmd="insertOrderedList" title="Нумерованный список">1. ☰</button>
                <button type="button" data-cmd="formatBlock" data-val="blockquote" title="Цитата">❝</button>
                <button type="button" data-cmd="insertHorizontalRule" title="Разделитель">―</button>
                <span class="tb-sep"></span>
                <button type="button" data-action="link" title="Ссылка">🔗</button>
                <button type="button" data-action="image" title="Вставить изображение">🖼️</button>
                <button type="button" data-action="table" title="Таблица">▦</button>
                <button type="button" data-cmd="removeFormat" title="Очистить формат">⌫</button>
            </div>
            <div class="wysiwyg" id="wysiwyg" contenteditable="true" spellcheck="false"><?= $initial['content'] ?: '<h2>Введение</h2><p>Начните повествование здесь…</p>' ?></div>
        </div>

        <!-- Колонка редактора инфобокса -->
        <aside class="editor-side">
            <div class="side-panel">
                <h3 class="panel-title">Редактор инфобокса</h3>
                <label class="field">Шаблон
                    <select id="ibTemplate">
                        <?php foreach ($templates as $name => $_): ?>
                            <option value="<?= e($name) ?>" <?= ($infobox['template'] ?? '') === $name ? 'selected' : '' ?>><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">Заголовок инфобокса
                    <input type="text" id="ibTitle" value="<?= e($infobox['title'] ?? '') ?>" placeholder="Имя / название">
                </label>

                <div class="field">
                    <span class="field-label">Изображение</span>
                    <div class="ib-image-wrap">
                        <img id="ibImagePreview" src="<?= e($infobox['image'] ?? '') ?>"
                             class="<?= empty($infobox['image']) ? 'is-empty' : '' ?>" alt="">
                        <div class="ib-image-actions">
                            <button type="button" class="btn-ghost" id="ibPickImage">🖼️ Выбрать</button>
                            <button type="button" class="btn-ghost btn-danger" id="ibClearImage">Убрать</button>
                        </div>
                    </div>
                </div>

                <div class="field">
                    <span class="field-label">Поля</span>
                    <div id="ibFields" class="ib-fields"></div>
                    <button type="button" class="btn-ghost btn-block" id="ibAddField">＋ Добавить поле</button>
                    <button type="button" class="btn-ghost btn-block" id="ibFillTemplate">↻ Заполнить по шаблону</button>
                </div>

                <div class="ib-live">
                    <span class="field-label">Предпросмотр</span>
                    <div id="ibPreview" class="ib-preview"></div>
                </div>
            </div>
        </aside>
    </div>
</div>

<!-- Окно импорта изображений -->
<dialog class="modal image-modal" id="imageModal">
    <div class="image-modal-head">
        <h3 class="modal-title">🖼️ Импорт изображений</h3>
        <button type="button" class="modal-close" id="imageModalClose">✕</button>
    </div>

    <div class="upload-tabs">
        <button type="button" class="tab active" data-tab="upload">Загрузить</button>
        <button type="button" class="tab" data-tab="url">По ссылке</button>
        <button type="button" class="tab" data-tab="library">Галерея</button>
    </div>

    <div class="tab-pane active" data-pane="upload">
        <div class="dropzone" id="dropzone">
            <div class="dropzone-inner">
                <span class="dz-icon">⤓</span>
                <p>Перетащите изображения сюда<br>или нажмите для выбора</p>
                <small>JPG, PNG, GIF, WebP, SVG — до 8 МБ</small>
            </div>
            <input type="file" id="fileInput" accept="image/*" multiple hidden>
        </div>
        <div class="upload-progress" id="uploadProgress"></div>
    </div>

    <div class="tab-pane" data-pane="url">
        <label class="field">Ссылка на изображение
            <input type="url" id="urlInput" placeholder="https://…/image.png">
        </label>
        <button type="button" class="btn-primary" id="urlInsert">Вставить по ссылке</button>
        <p class="hint">Изображение будет вставлено по прямой ссылке без сохранения в галерею.</p>
    </div>

    <div class="tab-pane" data-pane="library">
        <div class="gallery" id="gallery"><p class="muted">Загрузка галереи…</p></div>
    </div>
</dialog>
