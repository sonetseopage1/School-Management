
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import './cropper';

window.Swal = Swal;

// Confirm dialogs for destructive actions: <form data-confirm="Message">
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset?.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// Generic toggles: <button data-toggle="#id">
document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-toggle]');
    if (t) {
        document.querySelector(t.dataset.toggle)?.classList.toggle('hidden');
    }
    const c = e.target.closest('[data-close]');
    if (c) {
        document.querySelector(c.dataset.close)?.classList.add('hidden');
    }
});

// Toasts (SweetAlert2): window.toast('ok'|'info'|'warn'|'error', message | [messages]) and the flash messages from the server
const toastSettings = {
    ok: { icon: 'success', timer: 4000 },
    info: { icon: 'info', timer: 5000 },
    warn: { icon: 'warning', timer: 9000 },
    error: { icon: 'error', timer: 0 }, // stays until closed
};

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    showCloseButton: true,
    timerProgressBar: true,
    customClass: { popup: 'school-toast' },
    didOpen: (el) => {
        el.addEventListener('mouseenter', Swal.stopTimer);
        el.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

window.toast = (type, message, offset = '4.5rem') => {
    const { icon, timer } = toastSettings[type] ?? toastSettings.info;
    const messages = Array.isArray(message) ? message : [message];
    const options = { icon, didRender: () => (Swal.getContainer().style.paddingTop = offset) };
    if (timer) options.timer = timer;
    if (messages.length > 1) {
        options.html = `<ul class="school-toast-list">${messages.map((m) => `<li>${escapeHtml(m)}</li>`).join('')}</ul>`;
    } else {
        options.title = messages[0];
    }

    return Toast.fire(options);
};

const flash = document.getElementById('flash-toasts');
if (flash) {
    (async () => {
        for (const item of JSON.parse(flash.textContent)) {
            await window.toast(item.type, item.messages ?? item.message, flash.dataset.offset);
        }
    })();
}

// Bulk "mark all" helper: <button data-mark="present" data-scope="#attForm">
document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-mark]');
    if (!b) return;
    document.querySelectorAll(`${b.dataset.scope} input[type=radio][value="${b.dataset.mark}"]`).forEach((r) => (r.checked = true));
});

// Register service worker (app-like install / offline shell)
if ('serviceWorker' in navigator && location.protocol.startsWith('http')) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
