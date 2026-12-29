@extends('layouts.public')
@section('title', __('Gallery'))
@section('content')
    <section class="bg-cream py-14">
        <div class="mx-auto max-w-7xl px-5 text-center lg:px-8">
            <div class="text-xs font-black uppercase tracking-[.25em] text-brand">{{ __('Campus life') }}</div>
            <h1 class="mt-3 text-4xl font-black">{{ __('A peek into school life') }}</h1>
        </div>
    </section>
    <section class="py-14">
        <div class="mx-auto grid max-w-7xl grid-cols-2 gap-3 px-5 md:grid-cols-3 md:gap-4 lg:grid-cols-4 lg:px-8">
            @forelse ($items as $g)
                <button type="button" data-full="{{ media($g->image) }}" class="gal group relative aspect-square overflow-hidden rounded-3xl text-left">
                    <img class="h-full w-full object-cover transition duration-500 group-hover:scale-105" src="{{ media($g->image, asset('images/placeholder.svg')) }}" alt="{{ $g->t('title') }}" loading="lazy">
                    @if ($g->t('title'))
                        <div class="absolute inset-x-0 bottom-0 bg-linear-to-t from-black/70 to-transparent p-4 pt-10 text-sm font-black text-white">{{ $g->t('title') }}</div>
                    @endif
                </button>
            @empty
                <p class="col-span-full text-center text-slate-500">{{ __('No photos yet.') }}</p>
            @endforelse
        </div>
    </section>

    <div id="lightbox" class="fixed inset-0 z-[70] hidden items-center justify-center bg-black/85 p-4" onclick="this.classList.add('hidden')">
        <img id="lightboxImg" class="max-h-full max-w-full rounded-2xl" alt="">
        <span class="absolute right-5 top-5 text-3xl text-white">✕</span>
    </div>
    <script>
        document.querySelectorAll('.gal').forEach(b => b.addEventListener('click', () => {
            document.getElementById('lightboxImg').src = b.dataset.full;
            const lb = document.getElementById('lightbox');
            lb.classList.remove('hidden'); lb.classList.add('flex');
        }));
        document.getElementById('lightbox').addEventListener('click', e => e.currentTarget.classList.remove('flex'));
    </script>
@endsection
