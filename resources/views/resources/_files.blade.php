@php $groups = $owner->files->groupBy(fn ($f) => $f->group_name ?? ''); @endphp
@forelse ($groups as $group => $files)
    <div class="mt-3">
        @if ($group !== '')<div class="mb-1.5 text-xs font-black uppercase tracking-wide text-slate-400">{{ $group }}</div>@endif
        <ul class="grid gap-2">
            @foreach ($files as $file)
                <li class="rounded-2xl bg-slate-50 p-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-2xl">{{ $file->icon() }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate font-bold">{{ $file->title }}</div>
                            <div class="text-xs text-slate-400">{{ strtoupper($file->file_type) }} · {{ $file->humanSize() }}@if ($file->total_pages) · {{ n($file->total_pages) }} {{ __('pages') }}@endif</div>
                        </div>
                        @if (in_array($file->file_type, ['pdf', 'image'], true))
                            <a href="{{ route('app.resources.file.view', [$owner, $file]) }}" target="_blank" class="btn-soft btn-sm">👁️ {{ __('View') }}</a>
                        @endif
                        <a href="{{ route('app.resources.file.download', [$owner, $file]) }}" class="btn-primary btn-sm">⬇️ {{ __('Download') }}</a>
                    </div>
                    @if (! empty($zipEntries[$file->id]))
                        <details class="mt-2 text-xs text-slate-500">
                            <summary class="cursor-pointer font-bold">{{ __('Inside the ZIP') }} ({{ n(count($zipEntries[$file->id])) }})</summary>
                            <ul class="mt-1 max-h-40 overflow-y-auto pl-4">
                                @foreach ($zipEntries[$file->id] as $entry)<li class="list-disc">{{ $entry['name'] }}</li>@endforeach
                            </ul>
                        </details>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@empty
    <p class="mt-2 text-sm text-slate-400">{{ __('No files.') }}</p>
@endforelse
