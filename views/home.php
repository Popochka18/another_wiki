<?php
/** Главная страница: интерактивная карта мира. */
$pageTitle = 'Карта мира';
$markers = MapMarker::all();
$pages = Page::all();
$recent = array_slice(
    array_values((function ($p) {
        usort($p, fn($a, $b) => strcmp($b['updated_at'], $a['updated_at']));
        return $p;
    })($pages)),
    0,
    6
);
?>
<section class="hero">
    <h1 class="hero-title">Известный мир Этории</h1>
    <p class="hero-sub">Нажмите на метку, чтобы открыть летопись места. Перетаскивайте и приближайте карту колесом мыши.</p>
</section>

<div class="map-shell" id="worldMap"
     data-markers='<?= e(json_encode($markers, JSON_UNESCAPED_UNICODE)) ?>'
     data-edit-url="<?= e(url('view')) ?>">
    <div class="map-toolbar">
        <button type="button" data-map-action="zoom-in" title="Приблизить">＋</button>
        <button type="button" data-map-action="zoom-out" title="Отдалить">－</button>
        <button type="button" data-map-action="reset" title="Сбросить">⟲</button>
        <button type="button" data-map-action="toggle-add" title="Добавить метку">📍</button>
    </div>
    <div class="map-viewport" id="mapViewport">
        <div class="map-canvas" id="mapCanvas">
            <!-- SVG-карта рисуется без внешних библиотек -->
            <svg class="map-art" viewBox="0 0 1000 700" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
                <defs>
                    <radialGradient id="sea" cx="50%" cy="50%" r="75%">
                        <stop offset="0%" stop-color="#3a6b7a"/>
                        <stop offset="100%" stop-color="#1d3c4a"/>
                    </radialGradient>
                    <linearGradient id="land" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#e7d4a6"/>
                        <stop offset="100%" stop-color="#c9ac74"/>
                    </linearGradient>
                </defs>
                <rect width="1000" height="700" fill="url(#sea)"/>
                <!-- Континент -->
                <path d="M120,180 C200,90 380,70 520,120 C650,165 760,120 850,210
                         C930,290 900,430 800,500 C720,560 620,520 540,560
                         C440,610 320,600 240,540 C150,475 90,360 120,180 Z"
                      fill="url(#land)" stroke="#7a5a2e" stroke-width="3"/>
                <!-- Горы -->
                <g fill="#8a6a3a" stroke="#5e431f" stroke-width="2">
                    <path d="M180,210 l25,-45 l25,45 z"/>
                    <path d="M215,210 l25,-55 l25,55 z"/>
                    <path d="M250,210 l22,-40 l22,40 z"/>
                </g>
                <!-- Лес -->
                <g fill="#4a7a3a" opacity="0.85">
                    <circle cx="460" cy="280" r="16"/><circle cx="490" cy="270" r="14"/>
                    <circle cx="478" cy="300" r="15"/><circle cx="510" cy="295" r="12"/>
                </g>
                <!-- Река -->
                <path d="M300,200 C360,280 420,330 540,420 C600,470 640,520 700,560"
                      fill="none" stroke="#3a6b7a" stroke-width="6" opacity="0.6"/>
                <!-- Руины -->
                <g fill="#6a6a6a" stroke="#3a3a3a" stroke-width="2">
                    <rect x="560" y="520" width="10" height="30"/>
                    <rect x="578" y="528" width="10" height="22"/>
                    <rect x="596" y="520" width="10" height="30"/>
                </g>
                <text x="500" y="660" text-anchor="middle" font-family="Cinzel" font-size="26"
                      fill="#5e431f" opacity="0.55" letter-spacing="6">A E T H O R I A</text>
            </svg>
            <div class="map-markers" id="mapMarkers"></div>
        </div>
    </div>
    <div class="map-tooltip" id="mapTooltip" hidden></div>
</div>

<!-- Диалог добавления/редактирования метки -->
<dialog class="modal marker-modal" id="markerModal">
    <form method="dialog" id="markerForm">
        <h3 class="modal-title">Метка на карте</h3>
        <input type="hidden" name="id" id="markerId">
        <input type="hidden" name="x" id="markerX">
        <input type="hidden" name="y" id="markerY">
        <label>Название<input type="text" name="title" id="markerTitle" required></label>
        <label>Описание<textarea name="description" id="markerDesc" rows="2"></textarea></label>
        <label>Тип значка
            <select name="icon" id="markerIcon">
                <option value="capital">👑 Столица</option>
                <option value="city">🏰 Город</option>
                <option value="mountain">⛰️ Горы</option>
                <option value="forest">🌲 Лес</option>
                <option value="water">🌊 Воды</option>
                <option value="ruin">🏚️ Руины</option>
                <option value="battle">⚔️ Битва</option>
            </select>
        </label>
        <label>Связанная статья
            <select name="page_slug" id="markerPage">
                <option value="">— нет —</option>
                <?php foreach ($pages as $p): ?>
                    <option value="<?= e($p['slug']) ?>"><?= e($p['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="modal-actions">
            <button type="button" class="btn-danger" id="markerDelete" hidden>Удалить</button>
            <span class="spacer"></span>
            <button type="button" class="btn-ghost" id="markerCancel">Отмена</button>
            <button type="submit" class="btn-primary">Сохранить</button>
        </div>
    </form>
</dialog>

<section class="recent">
    <h2 class="section-heading">Свежие записи летописи</h2>
    <div class="card-grid">
        <?php foreach ($recent as $p): ?>
            <a class="card" href="<?= url('view', ['slug' => $p['slug']]) ?>">
                <h3><?= e($p['title']) ?></h3>
                <p><?= e($p['excerpt'] ?: 'Записи ещё не внесены…') ?></p>
                <span class="card-meta">Обновлено <?= e(human_date($p['updated_at'])) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
