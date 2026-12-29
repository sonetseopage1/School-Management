
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';
import './cropper';

window.Swal = Swal;

// Confirm dialogs for destructive actions: <form data-confirm="Message">
document.addEventListener('submit', (e) => {
    const form = e.target;
    const msg = form.dataset?.confirm;
    if (!msg || form.dataset.confirmed) return;
    e.preventDefault();
    const bn = document.documentElement.lang === 'bn';
    Swal.fire({
        title: msg,
        icon: form.dataset.confirmIcon || 'warning',
        showCancelButton: true,
        confirmButtonText: form.dataset.confirmYes || (bn ? 'হ্যাঁ' : 'Yes'),
        cancelButtonText: bn ? 'বাতিল' : 'Cancel',
        confirmButtonColor: '#17315C',
        cancelButtonColor: '#94a3b8',
        reverseButtons: true,
        focusCancel: true,
    }).then((r) => {
        if (r.isConfirmed) {
            form.dataset.confirmed = '1';
            form.submit();
        }
    });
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

// Show / hide toggle on every password field.
const EYE = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
const EYE_OFF = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.1 10.1 0 0 1 12 19c-6.4 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.1 9.1 0 0 1 12 5c6.4 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M1 1l22 22"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>';

function addPasswordToggles(root = document) {
    const bn = document.documentElement.lang === 'bn';
    root.querySelectorAll('input[type="password"]:not([data-has-toggle])').forEach((input) => {
        input.dataset.hasToggle = '1';
        const wrap = document.createElement('div');
        wrap.className = 'relative';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        input.classList.add('pr-12');

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.tabIndex = -1;
        btn.className = 'absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-400 hover:text-brand';
        btn.setAttribute('aria-label', bn ? 'পাসওয়ার্ড দেখান' : 'Show password');
        btn.innerHTML = EYE;
        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? EYE_OFF : EYE;
            btn.setAttribute('aria-label', show ? (bn ? 'পাসওয়ার্ড লুকান' : 'Hide password') : (bn ? 'পাসওয়ার্ড দেখান' : 'Show password'));
        });
        wrap.appendChild(btn);
    });
}

document.addEventListener('DOMContentLoaded', () => addPasswordToggles());

// A photo that fails to load (missing file, dead link, offline) is swapped for a placeholder once.
const PLACEHOLDER = '/images/placeholder.svg';

function useFallback(img) {
    if (img.dataset.fallbackDone || img.hasAttribute('data-no-fallback')) return;
    img.dataset.fallbackDone = '1';
    img.removeAttribute('srcset');
    img.src = PLACEHOLDER;
}

document.addEventListener('error', (e) => {
    if (e.target instanceof HTMLImageElement) useFallback(e.target);
}, true);

// Images that already failed before this script ran.
window.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('img').forEach((img) => {
        if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) useFallback(img);
    });
});
