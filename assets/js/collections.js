/* Управление коллекциями: создание, редактирование, удаление. */
(function (W) {
    'use strict';

    const modal = document.getElementById('collectionModal');
    if (!modal) return;

    const form = document.getElementById('collectionForm');
    const f = {
        slug: document.getElementById('colSlug'),
        icon: document.getElementById('colIcon'),
        name: document.getElementById('colName'),
        desc: document.getElementById('colDesc'),
        pages: document.getElementById('colPages'),
    };

    function open(data) {
        f.slug.value = data.slug || '';
        f.icon.value = data.icon || '📜';
        f.name.value = data.name || '';
        f.desc.value = data.description || '';
        const selected = data.pages || [];
        [...f.pages.options].forEach(o => { o.selected = selected.includes(o.value); });
        if (typeof modal.showModal === 'function') modal.showModal();
    }

    document.getElementById('newCollectionBtn').addEventListener('click', () => open({}));
    document.getElementById('colCancel').addEventListener('click', () => modal.close());

    document.querySelectorAll('[data-edit-collection]').forEach(btn => {
        btn.addEventListener('click', () => open(JSON.parse(btn.dataset.editCollection)));
    });

    document.querySelectorAll('[data-delete-collection]').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm('Удалить коллекцию? Статьи останутся нетронутыми.')) return;
            await W.api('delete_collection', { method: 'POST', body: { slug: btn.dataset.deleteCollection } });
            location.reload();
        });
    });

    form.addEventListener('submit', async () => {
        const pages = [...f.pages.selectedOptions].map(o => o.value);
        const res = await W.api('save_collection', {
            method: 'POST',
            body: {
                slug: f.slug.value,
                name: f.name.value,
                description: f.desc.value,
                icon: f.icon.value,
                pages,
            }
        });
        if (res.ok) { W.toast('Коллекция сохранена'); location.reload(); }
        else W.toast(res.error || 'Ошибка');
    });
})(window.Wiki);
