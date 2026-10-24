@extends('layouts.app')
@section('title', __('Share your opinion'))
@section('content')
    <x-head :title="__('Share your opinion')" :sub="__('Tell us what you think about the school. Approved opinions appear on the homepage.')" />

    <form method="POST" action="{{ route('app.opinion.store') }}" class="card max-w-2xl space-y-4">
        @csrf
        <div>
            <label class="label">{{ __('Rating') }}</label>
            <div class="flex gap-2" id="stars">
                @foreach ([1, 2, 3, 4, 5] as $r)
                    <label class="cursor-pointer text-3xl text-yellow-400"><input type="radio" name="rating" value="{{ $r }}" class="peer sr-only" @checked(old('rating', 5) == $r)><span class="star opacity-30 peer-checked:opacity-100">★</span></label>
                @endforeach
            </div>
        </div>
        <x-field name="body" type="textarea" rows="5" :label="__('Your opinion')" required :placeholder="__('Write at least 10 characters…')" />
        <button class="btn-primary">💬 {{ __('Submit') }}</button>
    </form>
    <script>
        // Light all stars up to the selected one
        const radios = document.querySelectorAll('#stars input'), stars = document.querySelectorAll('#stars .star');
        const paint = () => { const v = [...radios].findIndex(r => r.checked); stars.forEach((s, i) => s.style.opacity = i <= v ? 1 : .3); };
        radios.forEach(r => r.addEventListener('change', paint)); paint();
    </script>

    @if ($mine->count())
        <h2 class="mb-3 mt-8 font-black">{{ __('My opinions') }}</h2>
        <div class="grid gap-3 md:grid-cols-2">
            @foreach ($mine as $o)
                <div class="card !p-4">
                    <div class="flex justify-between"><span class="text-yellow-500">{{ str_repeat('★', $o->rating) }}</span><span class="badge {{ $o->is_approved ? 'bg-green-50 text-green-600' : 'bg-yellow-50 text-yellow-700' }}">{{ $o->is_approved ? __('Published') : __('Pending') }}</span></div>
                    <p class="mt-2 text-sm">{{ $o->body }}</p>
                    <form method="POST" action="{{ route('app.opinion.destroy', $o) }}" data-confirm="{{ __('Delete?') }}" class="mt-2">@csrf @method('DELETE')<button class="text-xs font-bold text-red-400">🗑️ {{ __('Delete') }}</button></form>
                </div>
            @endforeach
        </div>
    @endif
@endsection
