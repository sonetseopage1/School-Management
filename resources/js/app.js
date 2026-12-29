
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

// ---------------------------------------------------------------------------
// Android app (Capacitor shell around this site): forced updates and push token.
// Capacitor injects window.Capacitor with the native plugins; in a normal browser none of this runs.
// ---------------------------------------------------------------------------
const nativeApp = window.Capacitor?.isNativePlatform?.() ? window.Capacitor : null;

if (nativeApp) {
    document.addEventListener('DOMContentLoaded', () => initNativeApp(nativeApp.Plugins));
}

async function initNativeApp(plugins) {
    document.documentElement.classList.add('is-app');
    const bn = document.documentElement.lang === 'bn';
    const t = {
        forceTitle: bn ? 'নতুন সংস্করণ আবশ্যক' : 'Update required',
        forceText: bn ? 'অ্যাপটি ব্যবহার চালিয়ে যেতে সর্বশেষ সংস্করণ ইনস্টল করুন।' : 'Please install the latest version to keep using the app.',
        softTitle: bn ? 'নতুন সংস্করণ এসেছে' : 'A new version is available',
        update: bn ? 'আপডেট করুন' : 'Update now',
        later: bn ? 'পরে' : 'Later',
        hint: bn ? 'ডাউনলোড শেষে ফাইলটি খুলে "ইনস্টল" চাপুন।' : 'When the download finishes, open the file and tap Install.',
    };

    const info = await plugins.App?.getInfo?.().catch(() => null);
    const code = parseInt(info?.build, 10) || 0;
    let dialogOpen = false;

    const openUrl = (url) => (plugins.Browser?.open ? plugins.Browser.open({ url }) : window.open(url, '_system'));

    async function checkVersion() {
        if (dialogOpen || !code) return;
        let v;
        try {
            v = await (await fetch(`/mobile/version.json?code=${code}`, { cache: 'no-store' })).json();
        } catch {
            return;
        }
        if (!v.update) return;
        if (!v.force && sessionStorage.getItem('updateSkipped') === String(v.latest_code)) return;

        const notes = (bn ? v.notes_bn || v.notes : v.notes || v.notes_bn) || '';
        dialogOpen = true;
        const result = await Swal.fire({
            icon: v.force ? 'warning' : 'info',
            title: v.force ? t.forceTitle : t.softTitle,
            html: `<div style="text-align:left"><p>${v.force ? t.forceText : ''}</p>${notes ? `<p style="white-space:pre-line;margin-top:8px"><b>v${v.latest_name}</b><br>${notes.replace(/</g, '&lt;')}</p>` : ''}<p style="margin-top:8px;font-size:12px;opacity:.7">${t.hint}</p></div>`,
            confirmButtonText: t.update,
            confirmButtonColor: '#17315C',
            showCancelButton: !v.force,
            cancelButtonText: t.later,
            allowOutsideClick: !v.force,
            allowEscapeKey: !v.force,
            // A forced update keeps the dialog open after the download starts, so the app stays blocked.
            preConfirm: v.force ? () => { openUrl(v.url); return false; } : undefined,
        });
        dialogOpen = false;
        if (result.isConfirmed) openUrl(v.url);
        else sessionStorage.setItem('updateSkipped', String(v.latest_code));
    }

    checkVersion();
    plugins.App?.addListener?.('resume', checkVersion);

    setupPush(plugins, info?.version);
}

async function setupPush(plugins, appVersion) {
    const push = plugins.PushNotifications;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!push || !csrf || !document.querySelector('meta[name="auth-user"]')) return;

    const remember = (token) => {
        localStorage.setItem('deviceToken', token);
        document.querySelectorAll('form[action$="/logout"]').forEach((form) => {
            if (form.querySelector('input[name="device_token"]')) return;
            const input = Object.assign(document.createElement('input'), { type: 'hidden', name: 'device_token', value: token });
            form.appendChild(input);
        });
        fetch('/app/device-token', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
            body: JSON.stringify({ token, app_version: appVersion }),
        }).catch(() => {});
    };

    push.addListener('registration', (r) => remember(r.value));
    push.addListener('pushNotificationReceived', (n) => {
        window.dispatchEvent(new Event('chat:refresh'));
        window.toast?.('info', [n.title, n.body].filter(Boolean).join(': '));
    });
    push.addListener('pushNotificationActionPerformed', (a) => {
        const url = a.notification?.data?.url;
        if (url && url.startsWith(location.origin)) location.href = url;
    });

    let permission = await push.checkPermissions();
    if (permission.receive === 'prompt') permission = await push.requestPermissions();
    if (permission.receive === 'granted') push.register();
}

// <div data-live-refresh="8">: re-fetches the current page every N seconds and swaps in the fresh content (inbox).
document.querySelectorAll('[data-live-refresh]').forEach((el) => {
    const seconds = Math.max(3, parseInt(el.dataset.liveRefresh, 10) || 8);
    let busy = false;
    const refresh = async () => {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const html = await (await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' })).text();
            const fresh = new DOMParser().parseFromString(html, 'text/html').getElementById(el.id);
            if (fresh && fresh.innerHTML !== el.innerHTML) el.innerHTML = fresh.innerHTML;
        } catch {} finally { busy = false; }
    };
    setInterval(refresh, seconds * 1000);
    window.addEventListener('chat:refresh', refresh);
});

// Keyboard: remember when a text field is focused (and how tall the keyboard is when the page itself is not resized).
(() => {
    const root = document.documentElement;
    const isField = (el) => el && (el.tagName === 'TEXTAREA' || (el.tagName === 'INPUT' && !['checkbox', 'radio', 'file', 'button', 'submit', 'hidden', 'range'].includes(el.type)));
    document.addEventListener('focusin', (e) => { if (isField(e.target)) root.classList.add('typing'); });
    document.addEventListener('focusout', () => setTimeout(() => { if (!isField(document.activeElement)) root.classList.remove('typing'); }, 80));

    const vv = window.visualViewport;
    if (vv) {
        const update = () => {
            root.style.setProperty('--kb', Math.max(0, Math.round(window.innerHeight - vv.height - vv.offsetTop)) + 'px');
            if (root.classList.contains('typing')) window.dispatchEvent(new Event('keyboard:change'));
        };
        vv.addEventListener('resize', update);
        vv.addEventListener('scroll', update);
    }
    window.addEventListener('resize', () => { if (root.classList.contains('typing')) window.dispatchEvent(new Event('keyboard:change')); });
})();

// Study files: the web view cannot show or save them, so hand a short-lived signed link to the system browser.
if (nativeApp) {
    document.addEventListener('click', async (e) => {
        const a = e.target.closest?.('a[href*="/app/resources/"]');
        const m = a?.getAttribute('href').match(/\/app\/resources\/(\d+)\/files\/(\d+)\/(view|download)(?:\?|$)/);
        if (!m) return;
        e.preventDefault();
        try {
            const res = await fetch(`/app/resources/${m[1]}/files/${m[2]}/link?mode=${m[3]}`, { headers: { Accept: 'application/json' } });
            const { url } = await res.json();
            const browser = nativeApp.Plugins.Browser;
            if (browser?.open) browser.open({ url }); else window.open(url, '_system');
        } catch {
            window.location.href = a.href;
        }
    });
}
