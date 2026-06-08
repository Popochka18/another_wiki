/* Общие утилиты фэнтези-вики. */
window.Wiki = window.Wiki || {};

(function (W) {
    'use strict';

    /** Запрос к JSON-API. */
    W.api = async function (action, options = {}) {
        const opts = Object.assign({ headers: {} }, options);
        if (opts.body && typeof opts.body !== 'string' && !(opts.body instanceof FormData)) {
            opts.body = JSON.stringify(opts.body);
            opts.headers['Content-Type'] = 'application/json';
        }
        const res = await fetch('?api=' + encodeURIComponent(action), opts);
        let data;
        try { data = await res.json(); } catch (e) { data = { ok: false, error: 'Некорректный ответ сервера.' }; }
        return data;
    };

    /** Всплывающее уведомление. */
    W.toast = function (message, type = 'info') {
        const el = document.createElement('div');
        el.className = 'toast';
        el.textContent = message;
        document.body.appendChild(el);
        requestAnimationFrame(() => el.classList.add('show'));
        setTimeout(() => {
            el.classList.remove('show');
            setTimeout(() => el.remove(), 300);
        }, 2600);
    };

    W.escape = function (s) {
        const d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    };
})(window.Wiki);
