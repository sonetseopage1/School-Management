{{-- Single student report card. Expects: $exam, $subjects, $row, $student, $classSize --}}
<div class="report-card break-after-page">
    <div class="text-center">
        <h1 class="text-xl font-black uppercase">{{ $exam->t('name') }} — {{ n($exam->academic_year) }}</h1>
        <div class="text-sm font-bold">{{ __('Progress Report') }}</div>
    </div>
    <div class="mt-4 flex items-center gap-4 rounded-2xl border border-slate-300 p-3 text-sm">
        <img src="{{ $student->photoUrl() }}" class="h-20 w-20 rounded-xl object-cover" alt="">
        <div class="grid flex-1 grid-cols-2 gap-x-4 gap-y-1">
            <div><span class="text-slate-500">{{ __('Name') }}:</span> <b>{{ $student->t('name') }}</b></div>
            <div><span class="text-slate-500">ID:</span> <b>{{ $student->student_code }}</b></div>
            <div><span class="text-slate-500">{{ __('Class') }}:</span> <b>{{ $student->schoolClass->t('name') }} {{ $student->section ? '('.$student->section->name.')' : '' }}</b></div>
            <div><span class="text-slate-500">{{ __('Roll') }}:</span> <b>{{ n($student->roll ?? '—') }}</b></div>
            <div class="col-span-2"><span class="text-slate-500">{{ __('Guardian') }}:</span> <b>{{ $student->guardian?->displayName() ?? '—' }}</b></div>
        </div>
    </div>
    <table class="mt-4 w-full border-collapse text-sm">
        <thead><tr class="bg-slate-100 text-left text-xs uppercase">
            <th class="border border-slate-300 px-3 py-2">{{ __('Subject') }}</th>
            <th class="border border-slate-300 px-3 py-2 text-center">{{ __('Full') }}</th>
            <th class="border border-slate-300 px-3 py-2 text-center">{{ __('Obtained') }}</th>
            <th class="border border-slate-300 px-3 py-2 text-center">{{ __('Grade') }}</th>
            <th class="border border-slate-300 px-3 py-2 text-center">GP</th>
        </tr></thead>
        <tbody>
        @foreach ($subjects as $es)
            @php $l = $row['lines'][$es->subject_id]; @endphp
            <tr>
                <td class="border border-slate-300 px-3 py-2 font-bold">{{ $es->subject->t('name') }}</td>
                <td class="border border-slate-300 px-3 py-2 text-center">{{ n($es->full_marks) }}</td>
                <td class="border border-slate-300 px-3 py-2 text-center {{ $l['letter'] === 'F' ? 'font-black text-red-600' : '' }}">{{ $l['marks'] !== null ? n(rtrim(rtrim(number_format($l['marks'], 2), '0'), '.')) : ($l['absent'] ? 'AB' : '—') }}</td>
                <td class="border border-slate-300 px-3 py-2 text-center font-bold">{{ $l['letter'] }}</td>
                <td class="border border-slate-300 px-3 py-2 text-center">{{ n(number_format($l['gp'], 2)) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr class="bg-slate-50 font-black">
            <td class="border border-slate-300 px-3 py-2">{{ __('Total') }}</td>
            <td class="border border-slate-300 px-3 py-2 text-center">{{ n($row['full']) }}</td>
            <td class="border border-slate-300 px-3 py-2 text-center">{{ n(rtrim(rtrim(number_format($row['total'], 2), '0'), '.')) }}</td>
            <td class="border border-slate-300 px-3 py-2 text-center">{{ $row['letter'] }}</td>
            <td class="border border-slate-300 px-3 py-2 text-center">{{ n(number_format($row['gpa'], 2)) }}</td>
        </tr></tfoot>
    </table>
    <div class="mt-4 grid grid-cols-3 gap-3 text-center text-sm">
        <div class="rounded-xl border border-slate-300 p-3"><div class="text-xs text-slate-500">{{ __('Result') }}</div><div class="text-lg font-black {{ $row['passed'] ? 'text-green-600' : 'text-red-600' }}">{{ $row['passed'] ? __('Passed') : __('Failed') }}</div></div>
        <div class="rounded-xl border border-slate-300 p-3"><div class="text-xs text-slate-500">GPA</div><div class="text-lg font-black">{{ n(number_format($row['gpa'], 2)) }}</div></div>
        <div class="rounded-xl border border-slate-300 p-3"><div class="text-xs text-slate-500">{{ __('Merit position') }}</div><div class="text-lg font-black">{{ $row['position'] ? n($row['position']).' / '.n($classSize) : '—' }}</div></div>
    </div>
    <div class="mt-14 flex justify-between text-xs"><div class="border-t border-slate-400 px-4 pt-1">{{ __('Guardian') }}</div><div class="border-t border-slate-400 px-4 pt-1">{{ __('Class Teacher') }}</div><div class="border-t border-slate-400 px-4 pt-1">{{ __('Head Teacher') }}</div></div>
</div>
