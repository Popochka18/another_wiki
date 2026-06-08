/* Интерактивная карта мира — без внешних библиотек (чистый DOM/SVG). */
(function (W) {
    'use strict';

    const shell = document.getElementById('worldMap');
    if (!shell) return;

    const viewport = document.getElementById('mapViewport');
    const canvas = document.getElementById('mapCanvas');
    const layer = document.getElementById('mapMarkers');
    const tooltip = document.getElementById('mapTooltip');
    const editUrl = shell.dataset.editUrl;

    let markers = JSON.parse(shell.dataset.markers || '[]');

    // --- Состояние трансформации (pan & zoom) ---
    let scale = 1, tx = 0, ty = 0;
    let addMode = false;

    const ICONS = {
        capital: '👑', city: '🏰', mountain: '⛰️', forest: '🌲',
        water: '🌊', ruin: '🏚️', battle: '⚔️'
    };

    function applyTransform() {
        canvas.style.transform = `translate(${tx}px, ${ty}px) scale(${scale})`;
    }

    function clampScale(s) { return Math.max(0.6, Math.min(4, s)); }

    function renderMarkers() {
        layer.innerHTML = '';
        markers.forEach(m => {
            const el = document.createElement('div');
            el.className = 'map-marker';
            el.style.left = m.x + '%';
            el.style.top = m.y + '%';
            el.innerHTML = (ICONS[m.icon] || '📍') +
                `<span class="marker-label">${W.escape(m.title)}</span>`;
            el.addEventListener('click', (ev) => {
                ev.stopPropagation();
                if (addMode) { openMarkerEditor(m); return; }
                showTooltip(m, el);
            });
            el.addEventListener('contextmenu', (ev) => {
                ev.preventDefault();
                openMarkerEditor(m);
            });
            layer.appendChild(el);
        });
    }

    // --- Tooltip ---
    function showTooltip(m, el) {
        const link = m.page_slug
            ? `<a href="${editUrl}&slug=${encodeURIComponent(m.page_slug)}">Открыть летопись →</a>`
            : '<span class="muted">Нет связанной статьи</span>';
        tooltip.innerHTML = `<h4>${W.escape(m.title)}</h4><p>${W.escape(m.description || '')}</p>${link}`;
        tooltip.hidden = false;
        const shellRect = shell.getBoundingClientRect();
        const mRect = el.getBoundingClientRect();
        tooltip.style.left = (mRect.left - shellRect.left + mRect.width / 2) + 'px';
        tooltip.style.top = (mRect.top - shellRect.top) + 'px';
    }
    function hideTooltip() { tooltip.hidden = true; }

    viewport.addEventListener('click', hideTooltip);

    // --- Zoom колесом мыши ---
    viewport.addEventListener('wheel', (ev) => {
        ev.preventDefault();
        const rect = viewport.getBoundingClientRect();
        const mx = ev.clientX - rect.left;
        const my = ev.clientY - rect.top;
        const prev = scale;
        scale = clampScale(scale * (ev.deltaY < 0 ? 1.12 : 0.89));
        // Зум к точке курсора.
        tx = mx - (mx - tx) * (scale / prev);
        ty = my - (my - ty) * (scale / prev);
        applyTransform();
        hideTooltip();
    }, { passive: false });

    // --- Перетаскивание ---
    let dragging = false, lastX = 0, lastY = 0, moved = false;
    viewport.addEventListener('pointerdown', (ev) => {
        if (ev.target.closest('.map-marker')) return;
        dragging = true; moved = false;
        lastX = ev.clientX; lastY = ev.clientY;
        viewport.classList.add('grabbing');
        viewport.setPointerCapture(ev.pointerId);
    });
    viewport.addEventListener('pointermove', (ev) => {
        if (!dragging) return;
        const dx = ev.clientX - lastX, dy = ev.clientY - lastY;
        if (Math.abs(dx) + Math.abs(dy) > 3) moved = true;
        tx += dx; ty += dy;
        lastX = ev.clientX; lastY = ev.clientY;
        applyTransform();
    });
    viewport.addEventListener('pointerup', (ev) => {
        dragging = false;
        viewport.classList.remove('grabbing');
        // Клик по карте в режиме добавления — новая метка.
        if (addMode && !moved && !ev.target.closest('.map-marker')) {
            const rect = canvas.getBoundingClientRect();
            const x = ((ev.clientX - rect.left) / rect.width) * 100;
            const y = ((ev.clientY - rect.top) / rect.height) * 100;
            openMarkerEditor({ x: x.toFixed(1), y: y.toFixed(1) });
        }
    });

    // --- Панель инструментов ---
    shell.querySelectorAll('[data-map-action]').forEach(btn => {
        btn.addEventListener('click', () => {
            const a = btn.dataset.mapAction;
            if (a === 'zoom-in') { scale = clampScale(scale * 1.2); applyTransform(); }
            if (a === 'zoom-out') { scale = clampScale(scale * 0.83); applyTransform(); }
            if (a === 'reset') { scale = 1; tx = 0; ty = 0; applyTransform(); }
            if (a === 'toggle-add') {
                addMode = !addMode;
                btn.classList.toggle('active', addMode);
                viewport.style.cursor = addMode ? 'crosshair' : '';
                W.toast(addMode ? 'Режим меток: кликните по карте' : 'Режим меток выключен');
            }
        });
    });

    // --- Редактор метки ---
    const modal = document.getElementById('markerModal');
    const form = document.getElementById('markerForm');

    function openMarkerEditor(m) {
        hideTooltip();
        document.getElementById('markerId').value = m.id || '';
        document.getElementById('markerX').value = m.x;
        document.getElementById('markerY').value = m.y;
        document.getElementById('markerTitle').value = m.title || '';
        document.getElementById('markerDesc').value = m.description || '';
        document.getElementById('markerIcon').value = m.icon || 'city';
        document.getElementById('markerPage').value = m.page_slug || '';
        document.getElementById('markerDelete').hidden = !m.id;
        if (typeof modal.showModal === 'function') modal.showModal();
    }

    document.getElementById('markerCancel').addEventListener('click', () => modal.close());

    form.addEventListener('submit', async (ev) => {
        const payload = {
            id: document.getElementById('markerId').value,
            x: parseFloat(document.getElementById('markerX').value),
            y: parseFloat(document.getElementById('markerY').value),
            title: document.getElementById('markerTitle').value,
            description: document.getElementById('markerDesc').value,
            icon: document.getElementById('markerIcon').value,
            page_slug: document.getElementById('markerPage').value,
        };
        const res = await W.api('save_marker', { method: 'POST', body: payload });
        if (res.ok) {
            await reload();
            W.toast('Метка сохранена');
        }
    });

    document.getElementById('markerDelete').addEventListener('click', async () => {
        const id = document.getElementById('markerId').value;
        if (!id || !confirm('Удалить метку?')) return;
        await W.api('delete_marker', { method: 'POST', body: { id } });
        modal.close();
        await reload();
        W.toast('Метка удалена');
    });

    async function reload() {
        const res = await W.api('list_markers');
        if (res.ok) { markers = res.markers; renderMarkers(); }
    }

    applyTransform();
    renderMarkers();
})(window.Wiki);
