/* Редактор инфобоксов: поля, шаблоны, предпросмотр в реальном времени. */
(function (W) {
    'use strict';

    const root = document.getElementById('editorRoot');
    if (!root) return;

    const TEMPLATES = {
        'Персонаж': ['Раса', 'Титул', 'Дом', 'Статус', 'Оружие'],
        'Локация': ['Тип', 'Столица', 'Правитель', 'Население', 'Валюта'],
        'Артефакт': ['Тип', 'Материал', 'Редкость', 'Владелец'],
        'Существо': ['Тип', 'Среда обитания', 'Опасность', 'Размер'],
        'Событие': ['Эпоха', 'Дата', 'Участники', 'Итог'],
        'Организация': ['Тип', 'Лидер', 'Штаб', 'Девиз'],
    };

    const els = {
        template: document.getElementById('ibTemplate'),
        title: document.getElementById('ibTitle'),
        image: document.getElementById('ibImagePreview'),
        pick: document.getElementById('ibPickImage'),
        clear: document.getElementById('ibClearImage'),
        fields: document.getElementById('ibFields'),
        add: document.getElementById('ibAddField'),
        fill: document.getElementById('ibFillTemplate'),
        preview: document.getElementById('ibPreview'),
    };

    const initial = JSON.parse(root.dataset.initial || '{}');
    const ib = initial.infobox || { template: 'Персонаж', title: '', image: '', fields: [] };

    function addFieldRow(label = '', value = '') {
        const row = document.createElement('div');
        row.className = 'ib-field-row';
        row.innerHTML = `<span class="drag" title="Перетащить">⋮⋮</span>
            <input class="f-label" placeholder="Поле" value="${W.escape(label)}">
            <input class="f-value" placeholder="Значение" value="${W.escape(value)}">
            <button class="del" title="Удалить" type="button">✕</button>`;
        row.querySelector('.del').addEventListener('click', () => { row.remove(); render(); });
        row.querySelectorAll('input').forEach(i => i.addEventListener('input', render));
        enableDrag(row);
        els.fields.appendChild(row);
    }

    // Простое перетаскивание строк полей.
    function enableDrag(row) {
        const handle = row.querySelector('.drag');
        handle.addEventListener('mousedown', () => row.draggable = true);
        row.addEventListener('dragstart', e => { row.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; });
        row.addEventListener('dragend', () => { row.classList.remove('dragging'); row.draggable = false; render(); });
    }
    els.fields.addEventListener('dragover', e => {
        e.preventDefault();
        const dragging = els.fields.querySelector('.dragging');
        if (!dragging) return;
        const after = [...els.fields.querySelectorAll('.ib-field-row:not(.dragging)')]
            .find(r => e.clientY < r.getBoundingClientRect().top + r.offsetHeight / 2);
        els.fields.insertBefore(dragging, after || null);
    });

    function collect() {
        const fields = [...els.fields.querySelectorAll('.ib-field-row')].map(r => ({
            label: r.querySelector('.f-label').value,
            value: r.querySelector('.f-value').value,
        })).filter(f => f.label || f.value);
        return {
            template: els.template.value,
            title: els.title.value,
            image: els.image.dataset.url || '',
            fields,
        };
    }

    function render() {
        const data = collect();
        const rows = data.fields.map(f =>
            `<tr><th>${W.escape(f.label)}</th><td>${W.escape(f.value)}</td></tr>`).join('');
        const img = data.image
            ? `<figure class="infobox-image"><img src="${W.escape(data.image)}" alt=""></figure>` : '';
        els.preview.innerHTML = `<aside class="infobox">
            <div class="infobox-header">
                <span class="infobox-template">${W.escape(data.template)}</span>
                <h2 class="infobox-title">${W.escape(data.title || 'Без названия')}</h2>
            </div>${img}
            <table class="infobox-fields"><tbody>${rows}</tbody></table>
            <div class="infobox-footer"><span class="infobox-seal">✦</span></div>
        </aside>`;
    }

    // Внешний доступ к данным инфобокса для модуля сохранения.
    W.getInfobox = collect;

    // --- События ---
    els.template.addEventListener('change', render);
    els.title.addEventListener('input', render);

    els.add.addEventListener('click', () => { addFieldRow(); render(); });

    els.fill.addEventListener('click', () => {
        const tpl = TEMPLATES[els.template.value] || [];
        const existing = [...els.fields.querySelectorAll('.f-label')].map(i => i.value.trim());
        tpl.forEach(label => { if (!existing.includes(label)) addFieldRow(label, ''); });
        render();
    });

    els.pick.addEventListener('click', () => {
        W.openImagePicker(image => {
            els.image.src = image.url;
            els.image.dataset.url = image.url;
            els.image.classList.remove('is-empty');
            render();
        });
    });

    els.clear.addEventListener('click', () => {
        els.image.src = '';
        els.image.dataset.url = '';
        els.image.classList.add('is-empty');
        render();
    });

    // --- Инициализация ---
    if (ib.image) { els.image.dataset.url = ib.image; els.image.src = ib.image; els.image.classList.remove('is-empty'); }
    if (ib.fields && ib.fields.length) {
        ib.fields.forEach(f => addFieldRow(f.label, f.value));
    } else {
        (TEMPLATES[ib.template] || TEMPLATES['Персонаж']).forEach(l => addFieldRow(l, ''));
    }
    render();
})(window.Wiki);
