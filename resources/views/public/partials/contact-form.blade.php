@php $type = $type ?? 'contact'; @endphp
<form method="POST" action="{{ route('inquiry') }}" class="rounded-3xl border border-slate-100 bg-white p-6 shadow-soft sm:p-8">
    @csrf
    <input type="hidden" name="type" value="{{ $type }}">
    <h3 class="text-2xl font-black">{{ $type === 'admission' ? __('Admission enquiry') : __('Send us a message') }}</h3>
    <p class="mt-2 text-sm text-slate-500">{{ __("We'll get back to you as soon as possible.") }}</p>
    <div class="mt-6 space-y-4">
        <div><label class="label" for="name">{{ $type === 'admission' ? __("Guardian's name") : __('Your name') }}</label><input id="name" name="name" value="{{ old('name') }}" required class="input" placeholder="{{ __('Your full name') }}">@error('name')<p class="err">{{ $message }}</p>@enderror</div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label" for="email">{{ __('Email address') }}</label><input id="email" name="email" type="email" value="{{ old('email') }}" class="input" placeholder="you@example.com">@error('email')<p class="err">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="phone">{{ __('Phone') }}</label><input id="phone" name="phone" value="{{ old('phone') }}" class="input" placeholder="01XXXXXXXXX"></div>
        </div>
        <div>
            <label class="label" for="subject">{{ __('Subject') }}</label>
            @if ($type === 'admission')
                <input id="subject" name="subject" value="{{ old('subject') }}" class="input" placeholder="{{ __("Student's name, class and group applying for") }}">
            @else
                <select id="subject" name="subject" class="input">
                    <option value="Admission">{{ __('Admission') }}</option>
                    <option value="General inquiry">{{ __('General Inquiry') }}</option>
                    <option value="School portal">{{ __('School Portal') }}</option>
                </select>
            @endif
        </div>
        <div><label class="label" for="message">{{ __('Your message') }}</label><textarea id="message" name="message" required rows="4" class="input resize-y" placeholder="{{ __('How can we help?') }}">{{ old('message') }}</textarea>@error('message')<p class="err">{{ $message }}</p>@enderror</div>
        <button type="submit" class="btn-primary w-full py-4 text-base">{{ __('Send Message →') }}</button>
    </div>
</form>
