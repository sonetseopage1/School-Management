<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head', ['title' => __('Portal Login').' | '.config('school.name')])</head>
<body class="min-h-screen bg-[#F4F7FF] text-ink antialiased">
    @php
        $roles = [
            'admin' => ['🛡️', 'Admin'], 'accounts' => ['💰', 'Accounts'], 'teacher' => ['👩‍🏫', 'Teacher'],
            'guardian' => ['👨‍👩‍👧', 'Guardian'], 'student' => ['🎒', 'Student'],
        ];
        $demo = [
            'admin' => 'admin@school.test', 'accounts' => 'accounts@school.test', 'teacher' => 'teacher@school.test',
            'guardian' => 'guardian@school.test', 'student' => 'student@school.test',
        ];
    @endphp
    <div class="mx-auto flex min-h-screen max-w-md flex-col px-5 py-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('home') }}" class="text-sm font-extrabold text-brand">← {{ __('Home') }}</a>
            <a href="{{ route('locale', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-black">{{ app()->getLocale() === 'bn' ? 'EN' : 'বাংলা' }}</a>
        </div>

        <div class="flex flex-1 flex-col justify-center py-8">
            <div class="text-center">
                <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-3xl bg-brand text-5xl shadow-xl shadow-blue-200">🎒</div>
                <h1 class="mt-5 text-3xl font-black">{{ __('Welcome back!') }}</h1>
                <p class="mt-2 text-slate-500">{{ __('Log in to your school portal') }}</p>
                <div class="mt-3 text-3xl tracking-widest">🦒🦁🐯🐼🦅</div>
            </div>

            <form method="POST" action="{{ route('login') }}" class="mt-8 rounded-3xl border border-slate-100 bg-white p-6 shadow-soft">
                @csrf
                <div class="mb-5 grid grid-cols-5 gap-1.5">
                    @foreach ($roles as $key => [$icon, $label])
                        <button type="button" data-demo="{{ $demo[$key] }}" class="role-pick flex flex-col items-center gap-1 rounded-2xl border-2 py-2 text-[10px] font-extrabold {{ $role === $key ? 'border-brand bg-blue-50 text-brand' : 'border-transparent bg-slate-50 text-slate-500' }}">
                            <span class="text-xl">{{ $icon }}</span>{{ __($label) }}
                        </button>
                    @endforeach
                </div>
                <div class="space-y-4">
                    <div>
                        <label class="label" for="login">{{ __('Email or phone') }}</label>
                        <input id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" class="input" placeholder="you@example.com / 01XXXXXXXXX">
                        @error('login')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label" for="password">{{ __('Password') }}</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password" class="input" placeholder="••••••••">
                    </div>
                    <label class="flex items-center gap-2 text-sm font-semibold text-slate-600"><input type="checkbox" name="remember" class="h-4 w-4 rounded"> {{ __('Keep me logged in') }}</label>
                    <button class="btn-primary w-full py-4 text-base">{{ __('Login') }} →</button>
                </div>
                @if (app()->environment('local'))
                    <p class="mt-4 rounded-xl bg-yellow-50 p-3 text-xs leading-5 text-yellow-800">🔑 {{ __('Demo accounts: tap a role above to fill the email. Password for all:') }} <b>password</b></p>
                @endif
            </form>
        </div>
    </div>
    <script>
        document.querySelectorAll('.role-pick').forEach(b => b.addEventListener('click', () => {
            document.querySelectorAll('.role-pick').forEach(x => x.className = x.className.replace('border-brand bg-blue-50 text-brand', 'border-transparent bg-slate-50 text-slate-500'));
            b.className = b.className.replace('border-transparent bg-slate-50 text-slate-500', 'border-brand bg-blue-50 text-brand');
            @if (app()->environment('local'))
            document.getElementById('login').value = b.dataset.demo;
            document.getElementById('password').value = 'password';
            @endif
        }));
    </script>
</body>
</html>
