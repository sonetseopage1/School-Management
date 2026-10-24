@foreach ($faqs as $faq)
    <details class="faq group rounded-2xl border border-slate-100 bg-white p-5" @if ($loop->first) open @endif>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-extrabold">
            <span>{{ $faq->t('question') }}</span>
            <span class="text-xl text-brand transition group-open:rotate-45">+</span>
        </summary>
        <p class="mt-4 leading-7 text-slate-500">{{ $faq->t('answer') }}</p>
    </details>
@endforeach
<script>
    document.querySelectorAll('details.faq').forEach(d => d.addEventListener('toggle', () => {
        if (d.open) document.querySelectorAll('details.faq').forEach(o => { if (o !== d) o.open = false; });
    }));
</script>
