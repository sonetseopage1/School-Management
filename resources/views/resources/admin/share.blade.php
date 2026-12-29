@extends('layouts.app')
@section('title', __('Share resource'))
@section('content')
    <x-head :title="$resource->title" :sub="__('Choose who can see and download this resource.')" :back="route('app.resources.manage')">
        <a href="{{ route('app.resources.edit', $resource) }}" class="btn-soft">✏️ {{ __('Edit') }}</a>
    </x-head>

    <div class="grid gap-4 lg:grid-cols-[1fr_22rem]">
        <form method="POST" action="{{ route('app.resources.share.store', $resource) }}" class="card grid gap-4" id="share-form">
            @csrf
            <h2 class="font-black">🔗 {{ __('Share with') }}</h2>
            <div class="flex flex-wrap gap-2" id="scope-tabs">
                @foreach (array_filter(['branch' => auth()->user()->isSuperAdmin() ? '🏢 '.__('Branches') : null, 'class' => '🏫 '.__('Classes / sections'), 'student' => '🎓 '.__('Selected students'), 'teacher' => '👩‍🏫 '.__('Selected teachers'), 'all_students' => '🎓 '.__('All students'), 'all_teachers' => '👩‍🏫 '.__('All teachers')]) as $key => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="scope" value="{{ $key }}" class="peer sr-only" @checked(old('scope', auth()->user()->isSuperAdmin() ? 'branch' : 'class') === $key)>
                        <span class="block rounded-full bg-slate-100 px-4 py-2 text-sm font-extrabold text-slate-500 peer-checked:bg-brand peer-checked:text-white">{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            @error('scope')<p class="err">{{ $message }}</p>@enderror

            @if ($branches->isNotEmpty())
                <div data-scope="branch" class="grid gap-2 rounded-2xl border border-slate-100 p-2 sm:grid-cols-2" hidden>
                    <p class="text-xs font-bold text-slate-500 sm:col-span-2">{{ __('Make this resource available to the branch. Its manager can then share it with their own classes, students and teachers.') }}</p>
                    @foreach ($branches as $b)
                        <label class="flex items-center gap-2 rounded-xl px-2 py-1.5 text-sm font-bold hover:bg-slate-50"><input type="checkbox" name="branch_ids[]" value="{{ $b->id }}"> <x-icon name="🏢" /> {{ $b->t('name') }}</label>
                    @endforeach
                </div>
            @endif

            <div data-scope="class" class="grid gap-2">
                @foreach ($classes as $class)
                    <div class="rounded-2xl border border-slate-100 p-3">
                        <label class="flex items-center gap-2 text-sm font-black"><input type="checkbox" name="class_targets[]" value="{{ $class->id }}:0"> {{ $class->t('name') }} <span class="text-xs font-bold text-slate-400">({{ __('all sections') }})</span></label>
                        @if ($class->sections->isNotEmpty())
                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 pl-6">
                                @foreach ($class->sections as $section)
                                    <label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="class_targets[]" value="{{ $class->id }}:{{ $section->id }}"> {{ __('Section') }} {{ $section->name }}</label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
                @error('class_targets')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div data-scope="student" class="grid gap-2" hidden>
                <input type="search" id="student-filter" class="input" placeholder="🔍 {{ __('Filter students by name, class or roll') }}">
                <div class="max-h-80 overflow-y-auto rounded-2xl border border-slate-100 p-2">
                    @foreach ($students as $s)
                        <label class="student-row flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50" data-text="{{ strtolower($s->name.' '.$s->schoolClass?->name.' '.$s->roll) }}">
                            <input type="checkbox" name="student_ids[]" value="{{ $s->id }}"> {{ $s->t('name') }}
                            <span class="text-xs text-slate-400">{{ $s->schoolClass?->t('name') }}{{ $s->section ? ' — '.$s->section->name : '' }} · {{ __('Roll') }} {{ n($s->roll) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('student_ids')<p class="err">{{ $message }}</p>@enderror
            </div>

            <div data-scope="teacher" class="grid gap-1 rounded-2xl border border-slate-100 p-2 sm:grid-cols-2" hidden>
                @foreach ($teachers as $t)
                    <label class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50"><input type="checkbox" name="teacher_ids[]" value="{{ $t->id }}"> {{ $t->displayName() }}</label>
                @endforeach
                @error('teacher_ids')<p class="err sm:col-span-2">{{ $message }}</p>@enderror
            </div>

            <p data-scope="all_students" class="rounded-2xl bg-blue-50 p-4 text-sm font-bold text-brand" hidden>{{ __('Every student (and their guardians) will see this resource.') }}</p>
            <p data-scope="all_teachers" class="rounded-2xl bg-blue-50 p-4 text-sm font-bold text-brand" hidden>{{ __('Every teacher will see this resource.') }}</p>

            <div><button class="btn-primary">🔗 {{ __('Share') }}</button></div>
        </form>

        <div class="card h-fit">
            <h2 class="font-black">✅ {{ __('Already shared with') }}</h2>
            <p class="mt-1 text-xs text-slate-400">{{ __('Guardians see what their children can see.') }}</p>
            <ul class="mt-3 grid gap-2">
                @forelse ($shares as $share)
                    <li class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 px-3 py-2 text-sm">
                        <span class="min-w-0 truncate font-bold">{{ ['class' => '🏫', 'student' => '🎓', 'teacher' => '👩‍🏫', 'all_students' => '🎓', 'all_teachers' => '👩‍🏫', 'branch' => '🏢'][$share->scope] }} {{ $share->label() }}</span>
                        <form method="POST" action="{{ route('app.resources.share.destroy', [$resource, $share]) }}" data-confirm="{{ __('Remove this access?') }}">@csrf @method('DELETE')<button class="btn-danger btn-sm">✕</button></form>
                    </li>
                @empty
                    <li class="text-sm text-slate-400">{{ __('Nobody yet.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>

    <script>
        const form = document.getElementById('share-form');
        const showScope = () => {
            const scope = form.querySelector('input[name=scope]:checked').value;
            form.querySelectorAll('[data-scope]').forEach(el => { el.hidden = el.dataset.scope !== scope; });
        };
        form.querySelectorAll('input[name=scope]').forEach(r => r.addEventListener('change', showScope)); showScope();
        document.getElementById('student-filter').addEventListener('input', e => {
            const q = e.target.value.toLowerCase().trim();
            document.querySelectorAll('.student-row').forEach(r => { r.hidden = q !== '' && !r.dataset.text.includes(q); });
        });
    </script>
@endsection
