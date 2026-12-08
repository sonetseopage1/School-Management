@extends('layouts.app')
@section('title', __('ID Cards'))
@section('content')
    <x-head :title="__('Student ID cards')" :sub="__('Select a class, tick the students and print their cards.')" />
    <form method="GET" class="card mb-4 !p-4"><x-class-section :classes="$classes" :class-id="request('class')" :section-id="request('section')" :submit="true" /></form>

    @if (! request('class'))
        <x-empty icon="🪪" :text="__('Select a class to see its students.')" />
    @elseif ($students->isEmpty())
        <x-empty icon="🎓" :text="__('No students found.')" />
    @else
        <form method="POST" action="{{ route('app.idcards.print') }}" target="_blank">
            @csrf
            <div class="card !p-0">
                <div class="flex items-center justify-between border-b border-slate-100 p-4">
                    <label class="flex items-center gap-2 text-sm font-extrabold"><input type="checkbox" id="checkAll" checked class="h-5 w-5 rounded"> {{ __('Select all') }} ({{ n($students->count()) }})</label>
                    <button class="btn-primary">🖨️ {{ __('Generate ID cards') }}</button>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($students as $s)
                        <label class="flex cursor-pointer items-center gap-3 p-3 hover:bg-slate-50">
                            <input type="checkbox" name="students[]" value="{{ $s->id }}" checked class="stu h-5 w-5 rounded">
                            <img src="{{ $s->photoUrl() }}" class="h-10 w-10 rounded-xl object-cover" alt="">
                            <div class="min-w-0"><div class="truncate font-bold">{{ $s->t('name') }}</div><div class="text-xs text-slate-400">{{ $s->student_code }} · {{ __('Roll') }} {{ n($s->roll ?? '—') }}</div></div>
                        </label>
                    @endforeach
                </div>
            </div>
        </form>
        <script>document.getElementById('checkAll').addEventListener('change', e => document.querySelectorAll('.stu').forEach(c => c.checked = e.target.checked));</script>
    @endif
@endsection
