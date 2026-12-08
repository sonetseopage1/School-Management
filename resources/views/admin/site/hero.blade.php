@extends('layouts.app')
@section('title', __('Hero Image'))
@section('content')
    <x-head :title="__('Hero Image')" :sub="__('The large photo at the top of the homepage.')">
        <a href="{{ route('home') }}" target="_blank" class="btn-ghost">{{ __('View on website') }} ↗</a>
    </x-head>

    <form method="POST" enctype="multipart/form-data" action="{{ route('app.site.hero.update') }}" class="card space-y-4">
        @csrf @method('PUT')
        <img src="{{ $hero->imageUrl() }}" alt="" class="aspect-video w-full max-w-2xl rounded-xl object-cover">
        <x-field name="image" type="file" :label="__('Upload new photo')" accept="image/jpeg,image/png,image/webp" :hint="__('Best size 1920 × 1080 pixels, JPG, PNG or WebP, up to 6 MB. Keep people on the right side; the heading covers the left.')" />
        @if ($hero->image)
            <label class="flex items-center gap-2 text-sm font-semibold text-slate-600"><input type="checkbox" name="remove_image" value="1" class="h-4 w-4"> {{ __('Go back to the default photo') }}</label>
        @endif
        <button class="btn-primary">{{ __('Save') }}</button>
    </form>
@endsection
