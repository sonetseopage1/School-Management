@if (isset($students) && $students->count() > 1)
    <div class="no-print no-scrollbar -mx-4 mb-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:px-0">
        @foreach ($students as $s)
            <a href="{{ request()->fullUrlWithQuery(['student' => $s->id]) }}" class="flex shrink-0 items-center gap-2 rounded-2xl border-2 px-3 py-2 text-sm font-extrabold {{ $student && $student->id === $s->id ? 'border-brand bg-blue-50 text-brand' : 'border-transparent bg-white text-slate-500' }}">
                <img src="{{ $s->photoUrl() }}" class="h-8 w-8 rounded-full object-cover" alt="">{{ $s->t('name') }}
            </a>
        @endforeach
    </div>
@endif
