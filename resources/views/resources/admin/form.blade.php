@extends('layouts.app')
@php
    $editing = $resource->exists;
    $isPackage = (bool) old('is_package', $resource->is_package);
    $selectedItems = collect(old('items', $editing ? $resource->items->pluck('id')->all() : []))->map(fn ($i) => (int) $i)->all();
@endphp
@section('title', $editing ? __('Edit resource') : __('Add resource'))
@section('content')
    <x-head :title="$editing ? __('Edit resource') : __('Add resource')" :back="route('app.resources.manage')">
        @if ($editing)<a href="{{ route('app.resources.share', $resource) }}" class="btn-soft">🔗 {{ __('Share') }}</a>@endif
    </x-head>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('app.resources.update', $resource) : route('app.resources.store') }}" class="grid max-w-4xl gap-4">
        @csrf @if ($editing) @method('PUT') @endif

        <div class="card grid gap-4">
            <x-field name="title" :label="__('Title')" :value="$resource->title" required id="r_title" />
            <div class="grid gap-3 sm:grid-cols-3">
                <x-field name="study_resource_category_id" :label="__('Category')" :options="$categories->mapWithKeys(fn ($c) => [$c->id => $c->t('name')])" :blank="__('No category')" :value="$resource->study_resource_category_id" id="r_cat" />
                <x-field name="school_class_id" :label="__('Class (label only)')" :options="$classes->mapWithKeys(fn ($c) => [$c->id => $c->t('name')])" :blank="__('Any class')" :value="$resource->school_class_id" id="r_class" />
                <div>
                    <label class="label" for="r_sub">{{ __('Subject') }}</label>
                    <select name="subject_id" id="r_sub" class="input"></select>
                </div>
            </div>
            <x-field name="description" type="textarea" rows="4" :label="__('Description')" :value="$resource->description" id="r_desc" />
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                <label class="flex items-center gap-2 text-sm font-bold">
                    <input type="checkbox" name="is_package" value="1" id="is_package" @checked($isPackage)> 🎁 {{ __('This is a package (bundle of other resources)') }}
                </label>
                <label class="flex items-center gap-2 text-sm font-bold">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $resource->is_active))> {{ __('Active (visible to people it is shared with)') }}
                </label>
            </div>
        </div>

        {{-- single resource: files --}}
        <div class="card grid gap-4" id="files-box">
            <h2 class="font-black">📎 {{ __('Files') }}</h2>

            @if ($editing && $resource->files->isNotEmpty())
                <div class="overflow-x-auto rounded-2xl border border-slate-100">
                    <table class="tbl">
                        <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Title') }}</th><th>{{ __('Part / set') }}</th><th>{{ __('File type') }}</th><th>{{ __('Size') }}</th><th>{{ __('Remove') }}</th></tr></thead>
                        <tbody>
                            @foreach ($resource->files as $f)
                                <tr>
                                    <td class="min-w-[6rem]"><input type="number" min="0" name="file_order[{{ $f->id }}]" value="{{ old('file_order.'.$f->id, $f->sort_order) }}" class="input !py-1.5"></td>
                                    <td><input name="file_titles[{{ $f->id }}]" value="{{ old('file_titles.'.$f->id, $f->title) }}" class="input !py-1.5"></td>
                                    <td><input name="file_groups[{{ $f->id }}]" value="{{ old('file_groups.'.$f->id, $f->group_name) }}" class="input !py-1.5" placeholder="{{ __('Optional') }}"></td>
                                    <td class="whitespace-nowrap">{{ $f->icon() }} {{ strtoupper($f->file_type) }}@if ($f->total_pages) · {{ n($f->total_pages) }}p @endif</td>
                                    <td class="whitespace-nowrap">{{ $f->humanSize() }} <a href="{{ route('app.resources.file.view', [$resource, $f]) }}" target="_blank" class="font-bold text-brand">👁️</a></td>
                                    <td class="text-center"><input type="checkbox" name="remove_files[]" value="{{ $f->id }}"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <x-field name="files[]" type="file" multiple :label="$editing ? __('Add more files') : __('Upload files')" id="r_files" :hint="__('PDF, ZIP, image or PPTX. Up to 20 files, 200 MB each. The first file builds the demo.')" />
            @error('files.*')<p class="err">{{ $message }}</p>@enderror
            <x-field name="new_group" :label="__('Part / set name for these files (optional)')" id="r_group" :hint="__('Group files, e.g. “Chapter 1–5”.')" />
        </div>

        {{-- package: pick resources --}}
        <div class="card grid gap-3" id="items-box">
            <h2 class="font-black">🎁 {{ __('Resources in this package') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Sharing a package gives access to every resource inside it. Pick at least 2.') }}</p>
            <div class="grid max-h-72 gap-1 overflow-y-auto rounded-2xl border border-slate-100 p-3 sm:grid-cols-2">
                @forelse ($bundleChoices as $choice)
                    <label class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50">
                        <input type="checkbox" name="items[]" value="{{ $choice->id }}" @checked(in_array($choice->id, $selectedItems, true))> {{ $choice->title }}
                    </label>
                @empty
                    <p class="text-sm text-slate-400">{{ __('Add some single resources first.') }}</p>
                @endforelse
            </div>
            @error('items')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="card grid gap-4">
            <h2 class="font-black">👁️ {{ __('Cover & demo') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <x-field name="cover" type="file" accept="image/*" :label="__('Cover image (optional)')" id="r_cover" />
                    @if ($resource->cover_path)<img src="{{ media($resource->cover_path) }}" class="mt-2 h-24 rounded-xl object-cover" alt="">@endif
                </div>
                <x-field name="preview_pages" type="number" min="1" max="10" :label="__('Demo pages (PDF)')" :value="$resource->preview_pages" id="r_pages" :hint="__('The demo is built automatically from the first file, with a watermark.')" />
            </div>
            <div>
                <x-field name="demo_file" type="file" accept=".pdf,image/*" :label="__('Your own demo file (optional)')" id="r_demo" :hint="__('Use this if the automatic demo fails or you want to choose the pages yourself.')" />
                @if ($resource->demo_path)
                    <div class="mt-2 flex flex-wrap items-center gap-3 text-sm">
                        <a href="{{ media($resource->demo_path) }}" target="_blank" class="btn-soft btn-sm">👁️ {{ __('View current demo') }}</a>
                        <span class="text-xs text-slate-400">{{ $resource->demo_is_custom ? __('Custom demo') : __('Auto-generated demo') }}</span>
                        @if ($resource->demo_is_custom)
                            <label class="flex items-center gap-1.5 text-xs font-bold"><input type="checkbox" name="remove_demo" value="1"> {{ __('Go back to the automatic demo') }}</label>
                        @endif
                    </div>
                @elseif ($editing && ! $resource->is_package)
                    <p class="mt-2 text-xs font-bold text-amber-600">⚠️ {{ __('No demo yet.') }}</p>
                @endif
            </div>
        </div>

        <div class="flex gap-2">
            <button class="btn-primary">💾 {{ $editing ? __('Save changes') : __('Save & choose who sees it') }}</button>
            <a href="{{ route('app.resources.manage') }}" class="btn-ghost">{{ __('Cancel') }}</a>
        </div>
    </form>

    <script>
        const subjects = @json($subjects->map(fn ($s) => ['id' => $s->id, 'class' => $s->school_class_id, 'name' => $s->t('name')])->values());
        const classSel = document.getElementById('r_class'), subSel = document.getElementById('r_sub'), curSub = '{{ old('subject_id', $resource->subject_id) }}';
        const fillSubjects = (keep) => {
            subSel.innerHTML = '<option value="">' + @json(__('General')) + '</option>';
            subjects.filter(s => !classSel.value || String(s.class) === classSel.value).forEach(s => { const o = new Option(s.name, s.id); if (keep && String(s.id) === curSub) o.selected = true; subSel.add(o); });
        };
        classSel.addEventListener('change', () => fillSubjects(false)); fillSubjects(true);

        const pkg = document.getElementById('is_package'), filesBox = document.getElementById('files-box'), itemsBox = document.getElementById('items-box');
        const toggle = () => { filesBox.hidden = pkg.checked; itemsBox.hidden = !pkg.checked; };
        pkg.addEventListener('change', toggle); toggle();
    </script>
@endsection
