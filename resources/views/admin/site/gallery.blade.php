@extends('layouts.app')
@section('title', __('Gallery'))
@section('content')
    <x-head :title="__('Gallery')" :sub="__('Photos appear on the public Gallery page and homepage.')" />

    <form method="POST" enctype="multipart/form-data" action="{{ route('app.site.gallery.store') }}" class="card mb-5 grid gap-3 sm:grid-cols-2">
        @csrf
        <x-field name="image" type="file" :label="__('Upload photo')" accept="image/*" />
        <x-field name="image_url" type="url" :label="__('…or image URL')" placeholder="https://" />
        <x-field name="title" :label="__('Caption')" />
        <x-field name="title_bn" :label="__('Caption (Bangla)')" />
        <div class="sm:col-span-2"><button class="btn-primary">➕ {{ __('Add photo') }}</button></div>
    </form>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
        @forelse ($items as $g)
            <div class="group relative aspect-square overflow-hidden rounded-3xl bg-slate-100">
                <img src="{{ media($g->image, asset('images/placeholder.svg')) }}" class="h-full w-full object-cover" alt="" loading="lazy">
                <div class="absolute inset-x-0 bottom-0 bg-linear-to-t from-black/70 to-transparent p-3 pt-8 text-xs font-bold text-white">{{ $g->t('title') }}</div>
                <form method="POST" action="{{ route('app.site.gallery.destroy', $g) }}" data-confirm="{{ __('Delete this photo?') }}" class="absolute right-2 top-2">@csrf @method('DELETE')<button class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/90 shadow">🗑️</button></form>
            </div>
        @empty
            <div class="col-span-full"><x-empty icon="🖼️" :text="__('No photos yet.')" /></div>
        @endforelse
    </div>
@endsection
