@extends('layouts.public')
@section('title', $page === 'privacy' ? __('Privacy Policy') : __('Terms & Conditions'))
@section('content')
    <section class="py-14">
        <div class="mx-auto max-w-3xl px-5">
            <h1 class="text-4xl font-black">{{ $page === 'privacy' ? __('Privacy Policy') : __('Terms & Conditions') }}</h1>
            <div class="mt-6 space-y-4 leading-8 text-slate-600">
                @if ($page === 'privacy')
                    <p>{{ __('We collect only the information needed to run the school: student, guardian and staff details, attendance, results and fees.') }}</p>
                    <p>{{ __('Guardians can see only the records of their own children. Staff can access only the modules assigned to their role.') }}</p>
                    <p>{{ __('We never sell personal data. Contact the school office to correct or remove your information.') }}</p>
                @else
                    <p>{{ __('The portal is provided for school communication and record keeping. Keep your password private and log out on shared devices.') }}</p>
                    <p>{{ __('Notices, notes and messages must be used respectfully. The school may disable accounts that violate this rule.') }}</p>
                @endif
            </div>
        </div>
    </section>
@endsection
