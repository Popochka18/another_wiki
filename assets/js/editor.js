/* Визуальный редактор (WYSIWYG) и сохранение статьи. */
(function (W) {
    'use strict';

    const root = document.getElementById('editorRoot');
    if (!root) return;

    const editor = document.getElementById('wysiwyg');
    const toolbar = document.getElementById('wysiwygToolbar');
    const titleInput = document.getElementById('pageTitle');
    const themeSelect = document.getElementById('pageTheme');
    const saveBtn = document.getElementById('saveBtn');
    const status = document.getElementById('saveStatus');
    const editorMain = document.getElementById('editorMain');

    const initial = JSON.parse(root.dataset.initial || '{}');
    let currentSlug = initial.slug || '';

    // --- Команды форматирования ---
    toolbar.addEventListener('click', (ev) => {
        const btn = ev.target.closest('button');
        if (!btn) return;
        ev.preventDefault();
        editor.focus();

        if (btn.dataset.cmd) {
            const val = btn.dataset.val || null;
            if (btn.dataset.cmd === 'formatBlock' && val) {
                document.execCommand('formatBlock', false, val);
            } else {
                document.execCommand(btn.dataset.cmd, false, val);
            }
            return;
        }

        const action = btn.dataset.action;
        if (action === 'link') insertLink();
        if (action === 'image') insertImage();
        if (action === 'table') insertTable();
    });

    function insertLink() {
        const url = prompt('Ссылка (URL или ?r=view&slug=...):', 'https://');
        if (url) document.execCommand('createLink', false, url);
    }

    function insertImage() {
        W.openImagePicker(image => {
            const html = `<img src="${image.url}" alt="${W.escape(image.original_name || '')}">`;
            document.execCommand('insertHTML', false, html);
        });
    }

    function insertTable() {
        let html = '<table><tbody>';
        for (let r = 0; r < 2; r++) {
            html += '<tr>';
            for (let c = 0; c < 2; c++) {
                html += r === 0 ? '<th>Заголовок</th>' : '<td>Текст</td>';
            }
            html += '</tr>';
        }
        html += '</tbody></table><p><br></p>';
        document.execCommand('insertHTML', false, html);
    }

    // Вставка изображений из буфера обмена (data-URI → сервер).
    editor.addEventListener('paste', async (ev) => {
        const items = ev.clipboardData && ev.clipboardData.items;
        if (!items) return;
        for (const it of items) {
            if (it.type.startsWith('image/')) {
                ev.preventDefault();
                const file = it.getAsFile();
                const reader = new FileReader();
                reader.onload = async () => {
                    const res = await W.api('upload_image', {
                        method: 'POST',
                        body: { data: reader.result, name: 'pasted' }
                    });
                    if (res.ok) {
                        document.execCommand('insertHTML', false, `<img src="${res.image.url}" alt="">`);
                        W.toast('Изображение вставлено');
                    } else {
                        W.toast(res.error || 'Ошибка вставки');
                    }
                };
                reader.readAsDataURL(file);
            }
        }
    });

    // --- Смена темы оформления (живой предпросмотр) ---
    themeSelect.addEventListener('change', () => {
        editorMain.className = 'editor-main theme-' + themeSelect.value;
    });

    // --- Сохранение ---
    async function save() {
        const title = titleInput.value.trim();
        if (!title) { W.toast('Введите название статьи'); titleInput.focus(); return; }

        status.textContent = 'Сохранение…';
        const payload = {
            slug: currentSlug,
            title,
            content: editor.innerHTML,
            theme: themeSelect.value,
            infobox: W.getInfobox ? W.getInfobox() : null,
        };
        const res = await W.api('save_page', { method: 'POST', body: payload });
        if (res.ok) {
            currentSlug = res.slug;
            status.textContent = '✓ Сохранено';
            W.toast('Статья сохранена');
            // Обновляем URL без перезагрузки.
            history.replaceState(null, '', '?r=edit&slug=' + encodeURIComponent(res.slug));
            setTimeout(() => {
                if (confirm('Статья сохранена. Открыть её для просмотра?')) {
                    location.href = res.url;
                }
            }, 100);
        } else {
            status.textContent = '';
            W.toast(res.error || 'Ошибка сохранения');
        }
    }

    saveBtn.addEventListener('click', save);

    // Ctrl/Cmd + S
    document.addEventListener('keydown', (ev) => {
        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 's') {
            ev.preventDefault();
            save();
        }
    });

    // Сбрасываем статус при правках.
    editor.addEventListener('input', () => { status.textContent = ''; });
})(window.Wiki);
