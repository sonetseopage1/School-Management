@props(['icon' => '📄', 'text' => null])
<div class="rounded-3xl border-2 border-dashed border-slate-200 bg-white/60 p-10 text-center">
    <div class="text-5xl text-slate-400"><x-icon :name="$icon" /></div>
    <p class="mt-3 font-bold text-slate-500">{{ $text ?? __('Nothing here yet.') }}</p>
    <div class="mt-4">{{ $slot }}</div>
</div>
