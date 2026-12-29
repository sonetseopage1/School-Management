@extends('layouts.app')
@section('title', $other->displayName())
@section('subtitle', $other->roleLabel())
@section('content')
    <div class="hidden lg:block"><x-head :back="route('app.messages')" /></div>
    <div id="chatPage" class="mx-auto flex max-w-2xl flex-col overflow-hidden bg-[#efeae2] max-lg:min-h-[calc(100dvh-4.1rem-4rem-env(safe-area-inset-bottom))] lg:min-h-0 lg:rounded-3xl lg:border lg:border-slate-200 lg:shadow-sm">
        {{-- Contact bar --}}
        <div class="flex items-center gap-3 bg-[#f0f2f5] px-4 py-2.5">
            <a href="{{ route('app.messages') }}" class="-ml-1 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xl font-black text-slate-600 active:bg-slate-200 lg:hidden" aria-label="{{ __('Back') }}">←</a>
            <img src="{{ $other->avatarUrl() }}" class="h-10 w-10 rounded-full object-cover" alt="">
            <div class="min-w-0">
                <div class="truncate font-black leading-tight">{{ $other->displayName() }}</div>
                <div class="text-xs font-semibold text-slate-500">{{ $other->roleLabel() }}</div>
            </div>
        </div>

        <div id="chat" class="min-h-[55vh] flex-1 space-y-1.5 bg-[#efeae2] bg-[length:260px_260px] px-3 py-4" style="background-image:url('{{ asset('images/chat-bg.svg') }}')">
            @if ($messages->isEmpty())
                <div id="chatEmpty" class="flex justify-center pt-10"><span class="rounded-xl bg-[#fff5c4] px-4 py-2 text-center text-xs font-bold text-slate-600 shadow-sm">{{ __('Say hello to :name', ['name' => $other->displayName()]) }}</span></div>
            @endif
            @include('messages._items', ['messages' => $messages, 'previous' => null])
        </div>

        <form id="chatForm" method="POST" action="{{ route('app.messages.send') }}" class="safe-bottom sticky bottom-16 z-20 bg-[#f0f2f5] p-2.5 pb-4 lg:bottom-0 lg:pb-2.5">
            @csrf
            <input type="hidden" name="recipient_id" value="{{ $other->id }}">
            @if ($students->count())
                <select name="student_id" class="mb-2 w-full rounded-xl border-0 bg-white px-3 py-2 text-sm"><option value="">{{ __('About (optional): a child') }}</option>@foreach ($students as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
            @endif
            <div class="flex items-end gap-2">
                <textarea name="body" required rows="1" maxlength="3000" class="max-h-36 min-h-11 flex-1 resize-none rounded-3xl border-0 bg-white px-4 py-3 text-[15px] leading-snug outline-none focus:ring-2 focus:ring-[#00a884]/40" placeholder="{{ __('Type a message…') }}"></textarea>
                <button id="sendBtn" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#00a884] text-white shadow-md transition active:scale-95" aria-label="{{ __('Send') }}">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M3.400 20.400 21 12 3.400 3.600 3.400 10l12 2-12 2z"/></svg>
                </button>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const chat = document.getElementById('chat'), form = document.getElementById('chatForm');
            const box = form.querySelector('textarea'), btn = document.getElementById('sendBtn');
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const pollUrl = @js(route('app.messages.poll', $other));
            let lastId = {{ (int) $messages->max('id') }};
            let busy = false;

            const nearBottom = () => window.innerHeight + window.scrollY >= document.body.scrollHeight - 160;
            const toBottom = () => window.scrollTo({ top: document.body.scrollHeight });

            function append(html, force = false) {
                if (!html) return;
                const stick = force || nearBottom();
                document.getElementById('chatEmpty')?.remove();
                const holder = document.createElement('div');
                holder.innerHTML = html;
                [...holder.children].forEach((el) => {
                    const id = el.dataset.msg;
                    if (id && chat.querySelector(`[data-msg="${id}"]`)) return;
                    chat.appendChild(el);
                });
                if (stick) toBottom();
            }

            function markRead(ids) {
                ids.forEach((id) => chat.querySelector(`[data-tick="${id}"]`)?.setAttribute('stroke', '#53bdeb'));
            }

            async function poll() {
                if (busy || document.hidden) return;
                busy = true;
                try {
                    const r = await fetch(`${pollUrl}?after=${lastId}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
                    if (r.ok) {
                        const d = await r.json();
                        lastId = Math.max(lastId, d.last_id);
                        append(d.html);
                        markRead(d.read);
                    }
                } catch {} finally { busy = false; }
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!box.value.trim()) return;
                btn.disabled = true;
                try {
                    const r = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, credentials: 'same-origin' });
                    if (!r.ok) throw new Error();
                    const d = await r.json();
                    lastId = Math.max(lastId, d.last_id);
                    append(d.html, true);
                    box.value = '';
                    box.style.height = 'auto';
                } catch {
                    window.toast?.('warn', @js(__('Message could not be sent. Check your connection.')));
                } finally { btn.disabled = false; box.focus(); }
            });

            box.addEventListener('input', () => { box.style.height = 'auto'; box.style.height = Math.min(box.scrollHeight, 144) + 'px'; });
            // Desktop: Enter sends, Shift+Enter makes a new line. On phones Enter stays a new line.
            box.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey && !('ontouchstart' in window)) { e.preventDefault(); form.requestSubmit(); }
            });

            // Keyboard opened or resized: keep the latest message in view above the message box.
            box.addEventListener('focus', () => setTimeout(toBottom, 350));
            window.addEventListener('keyboard:change', () => setTimeout(toBottom, 50));

            setInterval(poll, 2500);
            document.addEventListener('visibilitychange', poll);
            window.addEventListener('chat:refresh', poll);
            toBottom();
        })();
    </script>
@endsection
