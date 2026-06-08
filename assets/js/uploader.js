/* Окно импорта изображений: загрузка, вставка по ссылке, галерея. */
(function (W) {
    'use strict';

    const modal = document.getElementById('imageModal');
    if (!modal) return;

    const fileInput = document.getElementById('fileInput');
    const dropzone = document.getElementById('dropzone');
    const progress = document.getElementById('uploadProgress');
    const gallery = document.getElementById('gallery');
    const urlInput = document.getElementById('urlInput');

    // Колбэк, которому передаётся выбранное изображение { url, ... }.
    let onPick = null;

    W.openImagePicker = function (callback) {
        onPick = callback;
        switchTab('upload');
        progress.innerHTML = '';
        if (typeof modal.showModal === 'function') modal.showModal();
        loadGallery();
    };

    function choose(image) {
        if (onPick) onPick(image);
        modal.close();
    }

    // --- Вкладки ---
    function switchTab(name) {
        modal.querySelectorAll('.tab').forEach(t => t.classList.toggle('active', t.dataset.tab === name));
        modal.querySelectorAll('.tab-pane').forEach(p => p.classList.toggle('active', p.dataset.pane === name));
        if (name === 'library') loadGallery();
    }
    modal.querySelectorAll('.tab').forEach(t => t.addEventListener('click', () => switchTab(t.dataset.tab)));
    document.getElementById('imageModalClose').addEventListener('click', () => modal.close());

    // --- Загрузка файлов ---
    dropzone.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => handleFiles(fileInput.files));

    ['dragover', 'dragenter'].forEach(evt =>
        dropzone.addEventListener(evt, e => { e.preventDefault(); dropzone.classList.add('dragover'); }));
    ['dragleave', 'drop'].forEach(evt =>
        dropzone.addEventListener(evt, e => { e.preventDefault(); dropzone.classList.remove('dragover'); }));
    dropzone.addEventListener('drop', e => handleFiles(e.dataTransfer.files));

    function handleFiles(files) {
        [...files].forEach(uploadFile);
    }

    function uploadFile(file) {
        if (!file.type.startsWith('image/')) {
            W.toast('Это не изображение: ' + file.name);
            return;
        }
        const row = document.createElement('div');
        row.className = 'upload-item';
        row.innerHTML = `<span>${W.escape(file.name)}</span><span class="bar"><span></span></span>`;
        progress.appendChild(row);
        const bar = row.querySelector('.bar span');

        const fd = new FormData();
        fd.append('file', file);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', '?api=upload_image');
        xhr.upload.onprogress = e => {
            if (e.lengthComputable) bar.style.width = (e.loaded / e.total * 100) + '%';
        };
        xhr.onload = () => {
            let data = {};
            try { data = JSON.parse(xhr.responseText); } catch (e) {}
            if (data.ok) {
                bar.style.width = '100%';
                row.querySelector('span').textContent = '✓ ' + file.name;
                W.toast('Загружено: ' + file.name);
                choose(data.image);
            } else {
                row.querySelector('span').textContent = '✗ ' + (data.error || 'Ошибка');
            }
        };
        xhr.onerror = () => { row.querySelector('span').textContent = '✗ Ошибка сети'; };
        xhr.send(fd);
    }

    // --- Вставка по ссылке ---
    document.getElementById('urlInsert').addEventListener('click', () => {
        const url = urlInput.value.trim();
        if (!url) { W.toast('Введите ссылку'); return; }
        choose({ url, original_name: url.split('/').pop() });
        urlInput.value = '';
    });

    // --- Галерея ---
    async function loadGallery() {
        gallery.innerHTML = '<p class="muted">Загрузка…</p>';
        const res = await W.api('list_images');
        if (!res.ok || !res.images.length) {
            gallery.innerHTML = '<p class="muted">В галерее пока нет изображений.</p>';
            return;
        }
        gallery.innerHTML = '';
        res.images.forEach(img => {
            const item = document.createElement('div');
            item.className = 'gallery-item';
            item.innerHTML = `<img src="${W.escape(img.url)}" alt="${W.escape(img.original_name)}" loading="lazy">
                <button class="del-img" title="Удалить">✕</button>`;
            item.querySelector('img').addEventListener('click', () => choose(img));
            item.querySelector('.del-img').addEventListener('click', async (e) => {
                e.stopPropagation();
                if (!confirm('Удалить изображение из галереи?')) return;
                await W.api('delete_image', { method: 'POST', body: { id: img.id } });
                loadGallery();
            });
            gallery.appendChild(item);
        });
    }
})(window.Wiki);
