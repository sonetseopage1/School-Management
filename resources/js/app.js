
import './cropper';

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

// Toasts: fade out after data-timeout ms (0 keeps it until closed), close with the ✕ button
document.querySelectorAll('[data-toast]').forEach((el) => {
    const timeout = Number(el.dataset.timeout);
    if (timeout) {
        setTimeout(() => el.classList.add('opacity-0', '-translate-y-2'), timeout - 500);
        setTimeout(() => el.remove(), timeout);
    }
});
document.addEventListener('click', (e) => {
    e.target.closest('[data-toast-close]')?.closest('[data-toast]')?.remove();
});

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
