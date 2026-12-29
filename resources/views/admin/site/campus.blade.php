@extends('layouts.app')
@section('title', __('Campus & Facilities'))
@section('content')
    <x-head :title="__('Campus & Facilities')" :sub="__('This section appears on the homepage.')">
        <a href="{{ route('home') }}#campus" target="_blank" class="btn-ghost">{{ __('View on website') }} ↗</a>
    </x-head>

    <form method="POST" enctype="multipart/form-data" action="{{ route('app.site.campus.update') }}" class="card mb-5 grid gap-3 sm:grid-cols-2">
        @csrf @method('PUT')
        <x-field name="youtube_url" type="url" :label="__('YouTube video link')" :value="$section->youtube_url" placeholder="https://www.youtube.com/watch?v=..." :hint="__('Leave empty to show only the photo.')" class="sm:col-span-2" />
        <div class="sm:col-span-2">
            <x-field name="image" type="file" :label="__('Campus photo')" accept="image/jpeg,image/png,image/webp" :hint="__('Wide photo, JPG, PNG or WebP, up to 6 MB. Without a photo the video thumbnail is used.')" />
            @if ($section->image)
                <img src="{{ media($section->image) }}" alt="" class="mt-3 h-32 rounded-xl object-cover">
                <label class="mt-2 flex items-center gap-2 text-sm font-semibold text-slate-600"><input type="checkbox" name="remove_image" value="1" class="h-4 w-4"> {{ __('Remove this photo') }}</label>
            @endif
        </div>
        <x-field name="badge" :label="__('Label on the photo')" :value="$section->badge" :placeholder="__('Green, spacious and modern campus')" />
        <x-field name="badge_bn" :label="__('Label on the photo (Bangla)')" :value="$section->badge_bn" />
        <x-field name="title" :label="__('Heading')" :value="$section->title" placeholder="A World-Class Learning Environment" />
        <x-field name="title_bn" :label="__('Heading (Bangla)')" :value="$section->title_bn" />
        <x-field name="description" type="textarea" :label="__('Description')" :value="$section->description" />
        <x-field name="description_bn" type="textarea" :label="__('Description (Bangla)')" :value="$section->description_bn" />
        <div class="sm:col-span-2"><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>

    <h2 class="mb-3 text-lg font-black">{{ __('Facility photos') }}</h2>

    <form method="POST" enctype="multipart/form-data" action="{{ route('app.site.facilities.store') }}" class="card mb-5 grid gap-3 sm:grid-cols-4">
        @csrf
        <x-field name="facility_image" type="file" :label="__('Upload photo')" accept="image/jpeg,image/png,image/webp" required />
        <x-field name="facility_title" :label="__('Name')" required />
        <x-field name="facility_title_bn" :label="__('Name (Bangla)')" />
        <div class="self-end"><button class="btn-primary w-full">{{ __('Add photo') }}</button></div>
    </form>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @forelse ($facilities as $facility)
            <div class="card !p-3">
                <img src="{{ media($facility->image, asset('images/placeholder.svg')) }}" alt="" class="aspect-video w-full rounded-xl object-cover" loading="lazy">
                <div class="mt-2 truncate font-black">{{ $facility->t('title') }}</div>
                <form method="POST" action="{{ route('app.site.facilities.destroy', $facility) }}" data-confirm="{{ __('Delete this photo?') }}" class="mt-2">
                    @csrf @method('DELETE')
                    <button class="btn-danger btn-sm w-full">{{ __('Delete') }}</button>
                </form>
            </div>
        @empty
            <div class="col-span-full"><x-empty icon="🖼️" :text="__('No photos yet.')" /></div>
        @endforelse
    </div>
@endsection
