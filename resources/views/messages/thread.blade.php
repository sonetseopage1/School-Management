@extends('layouts.app')
@section('title', $other->displayName())
@section('subtitle', $other->roleLabel())
@section('content')
    <x-head :back="route('app.messages')" />
    <div class="mx-auto max-w-2xl">
        <div id="chat" class="space-y-2 pb-4">
            @forelse ($messages as $m)
                @php $mine = $m->sender_id === auth()->id(); @endphp
                <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[82%] rounded-3xl px-4 py-2.5 text-sm shadow-sm {{ $mine ? 'rounded-br-md bg-brand text-white' : 'rounded-bl-md bg-white' }}">
                        @if ($m->student)<div class="mb-1 text-[10px] font-extrabold uppercase {{ $mine ? 'text-blue-100' : 'text-brand' }}">🎓 {{ $m->student->name }}</div>@endif
                        <div class="whitespace-pre-line break-words">{{ $m->body }}</div>
                        <div class="mt-1 text-right text-[10px] {{ $mine ? 'text-blue-100' : 'text-slate-400' }}">{{ dfmt($m->created_at, 'd M, h:i A') }}</div>
                    </div>
                </div>
            @empty
                <x-empty icon="💬" :text="__('Say hello to :name', ['name' => $other->displayName()])" />
            @endforelse
        </div>

        <form method="POST" action="{{ route('app.messages.send') }}" class="safe-bottom sticky bottom-20 z-20 rounded-3xl border border-slate-100 bg-white p-3 shadow-2xl lg:bottom-4">
            @csrf
            <input type="hidden" name="recipient_id" value="{{ $other->id }}">
            @if ($students->count())
                <select name="student_id" class="input mb-2 !py-2 text-sm"><option value="">{{ __('About (optional): a child') }}</option>@foreach ($students as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
            @endif
            <div class="flex items-end gap-2">
                <textarea name="body" required rows="1" maxlength="3000" class="input resize-none" placeholder="{{ __('Type a message…') }}" oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,140)+'px'"></textarea>
                <button class="btn-primary h-12 shrink-0 !px-5">➤</button>
            </div>
        </form>
    </div>
    <script>window.scrollTo(0, document.body.scrollHeight);</script>
@endsection
