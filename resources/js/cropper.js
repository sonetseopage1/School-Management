// Photo cropper: any <input type="file" data-crop> opens a zoom / drag / replace dialog.
// The cropped square is written back into the input, so the normal form submit uploads it.
const T = window.__cropText || {};
const t = (k, d) => T[k] || d;

let modal, stage, img, slider, state;

function build() {
    modal = document.createElement('div');
    modal.className = 'fixed inset-0 z-[100] hidden items-end justify-center bg-ink/70 sm:items-center';
    modal.innerHTML = `
      <div class="w-full max-w-md rounded-t-[2rem] bg-white p-5 shadow-2xl sm:rounded-[2rem]">
        <div class="flex items-center justify-between">
          <h3 class="text-lg font-black">${t('title', 'Adjust photo')}</h3>
          <button type="button" data-act="cancel" class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100">✕</button>
        </div>
        <p class="mt-1 text-xs text-slate-500">${t('hint', 'Drag to move · scroll, pinch or use the slider to zoom')}</p>
        <div id="cropStage" class="relative mx-auto mt-4 aspect-square w-full max-w-[320px] cursor-grab touch-none select-none overflow-hidden rounded-3xl bg-slate-900">
          <img id="cropImg" class="absolute left-0 top-0 max-w-none origin-top-left" draggable="false" alt="">
          <div class="pointer-events-none absolute inset-0 rounded-3xl ring-4 ring-white/80"></div>
          <div class="pointer-events-none absolute inset-0" style="background:radial-gradient(circle at center, transparent 62%, rgba(0,0,0,.45) 63%)"></div>
          <div class="pointer-events-none absolute inset-0 opacity-40" style="background-image:linear-gradient(to right,#fff 1px,transparent 1px),linear-gradient(to bottom,#fff 1px,transparent 1px);background-size:33.333% 33.333%"></div>
        </div>
        <div class="mx-auto mt-4 flex max-w-[320px] items-center gap-3">
          <button type="button" data-act="out" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xl font-black">−</button>
          <input id="cropZoom" type="range" min="1" max="4" step="0.01" value="1" class="w-full accent-[#4667F5]">
          <button type="button" data-act="in" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xl font-black">+</button>
        </div>
        <div class="mt-5 grid grid-cols-3 gap-2">
          <button type="button" data-act="replace" class="btn-ghost">🔄 ${t('replace', 'Replace')}</button>
          <button type="button" data-act="reset" class="btn-ghost">↺ ${t('reset', 'Fit')}</button>
          <button type="button" data-act="apply" class="btn-primary">✓ ${t('apply', 'Use photo')}</button>
        </div>
      </div>`;
    document.body.appendChild(modal);
    stage = modal.querySelector('#cropStage');
    img = modal.querySelector('#cropImg');
    slider = modal.querySelector('#cropZoom');

    modal.addEventListener('click', (e) => {
        const a = e.target.closest('[data-act]')?.dataset.act;
        if (!a) return;
        if (a === 'cancel') close(true);
        if (a === 'apply') apply();
        if (a === 'replace') state.input.click();
        if (a === 'reset') fit();
        if (a === 'in') setZoom(state.zoom + 0.2);
        if (a === 'out') setZoom(state.zoom - 0.2);
    });
    slider.addEventListener('input', () => setZoom(parseFloat(slider.value)));
    stage.addEventListener('wheel', (e) => { e.preventDefault(); setZoom(state.zoom + (e.deltaY < 0 ? 0.1 : -0.1), e); }, { passive: false });

    // pointer drag + pinch
    const pts = new Map();
    let startDist = 0, startZoom = 1;
    stage.addEventListener('pointerdown', (e) => {
        stage.setPointerCapture(e.pointerId);
        pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (pts.size === 2) { const [a, b] = [...pts.values()]; startDist = Math.hypot(a.x - b.x, a.y - b.y); startZoom = state.zoom; }
        stage.classList.add('cursor-grabbing');
    });
    stage.addEventListener('pointermove', (e) => {
        if (!pts.has(e.pointerId)) return;
        const prev = pts.get(e.pointerId);
        pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
        if (pts.size === 2) {
            const [a, b] = [...pts.values()];
            setZoom(startZoom * Math.hypot(a.x - b.x, a.y - b.y) / startDist);
        } else {
            state.x += e.clientX - prev.x; state.y += e.clientY - prev.y; draw();
        }
    });
    const up = (e) => { pts.delete(e.pointerId); stage.classList.remove('cursor-grabbing'); };
    stage.addEventListener('pointerup', up);
    stage.addEventListener('pointercancel', up);
}

function size() { return stage.clientWidth; }

function fit() {
    const s = size();
    state.base = Math.max(s / img.naturalWidth, s / img.naturalHeight); // cover
    state.zoom = 1;
    state.x = (s - img.naturalWidth * state.base) / 2;
    state.y = (s - img.naturalHeight * state.base) / 2;
    slider.value = 1;
    draw();
}

function setZoom(z, e) {
    z = Math.min(4, Math.max(1, z));
    const s = size();
    // zoom around the pointer (or centre) so the picture stays under the cursor
    let cx = s / 2, cy = s / 2;
    if (e && e.clientX !== undefined) { const r = stage.getBoundingClientRect(); cx = e.clientX - r.left; cy = e.clientY - r.top; }
    const k = z / state.zoom;
    state.x = cx - (cx - state.x) * k;
    state.y = cy - (cy - state.y) * k;
    state.zoom = z;
    slider.value = z;
    draw();
}

function draw() {
    const s = size();
    const w = img.naturalWidth * state.base * state.zoom, h = img.naturalHeight * state.base * state.zoom;
    // keep the image covering the frame
    state.x = Math.min(0, Math.max(s - w, state.x));
    state.y = Math.min(0, Math.max(s - h, state.y));
    img.style.width = w + 'px';
    img.style.height = h + 'px';
    img.style.transform = `translate(${state.x}px, ${state.y}px)`;
}

function open(input, file) {
    if (!modal) build();
    if (state && state.url) URL.revokeObjectURL(state.url);
    state = { input, url: URL.createObjectURL(file), x: 0, y: 0, zoom: 1, base: 1 };
    modal.classList.remove('hidden'); modal.classList.add('flex');
    document.body.classList.add('overflow-hidden');
    img.onload = fit;
    img.src = state.url;
}

function close(clear) {
    modal.classList.add('hidden'); modal.classList.remove('flex');
    document.body.classList.remove('overflow-hidden');
    if (clear && state.input.dataset.cropped !== '1') state.input.value = '';
}

function apply() {
    const out = 640, s = size();
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = out;
    const scale = out / s;
    canvas.getContext('2d').drawImage(img, state.x * scale, state.y * scale, img.naturalWidth * state.base * state.zoom * scale, img.naturalHeight * state.base * state.zoom * scale);
    canvas.toBlob((blob) => {
        const file = new File([blob], 'photo.jpg', { type: 'image/jpeg' });
        const dt = new DataTransfer();
        dt.items.add(file);
        state.input.dataset.skip = '1';
        state.input.files = dt.files;
        state.input.dataset.cropped = '1';
        const prev = state.input.closest('form')?.querySelector('img[data-crop-target]');
        if (prev) prev.src = URL.createObjectURL(blob);
        close(false);
    }, 'image/jpeg', 0.9);
}

document.addEventListener('change', (e) => {
    const input = e.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || input.dataset.crop === undefined) return;
    if (input.dataset.skip) { delete input.dataset.skip; return; }
    const file = input.files[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) { input.value = ''; return; }
    input.dataset.cropped = '0';
    open(input, file);
});
