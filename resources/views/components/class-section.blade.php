@props(['classes', 'classId' => null, 'sectionId' => null, 'classKey' => 'class', 'sectionKey' => 'section', 'required' => false, 'submit' => false, 'sectionBlank' => null])
@php $uid = 'cs'.\Illuminate\Support\Str::random(5); @endphp
<div {{ $attributes->merge(['class' => 'grid grid-cols-2 gap-3']) }}>
    <div>
        <label class="label">{{ __('Class') }}</label>
        <select name="{{ $classKey }}" id="{{ $uid }}c" class="input" @required($required)>
            <option value="">{{ __('Select class') }}</option>
            @foreach ($classes as $c)<option value="{{ $c->id }}" @selected((string) old($classKey, $classId) === (string) $c->id)>{{ $c->t('name') }}</option>@endforeach
        </select>
    </div>
    <div>
        <label class="label">{{ __('Section') }}</label>
        <select name="{{ $sectionKey }}" id="{{ $uid }}s" class="input"></select>
    </div>
</div>
<script>
(() => {
    const data = @json($classes->mapWithKeys(fn ($c) => [$c->id => $c->sections->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()]));
    const c = document.getElementById('{{ $uid }}c'), s = document.getElementById('{{ $uid }}s');
    const current = '{{ old($sectionKey, $sectionId) }}';
    const fill = (keep) => {
        s.innerHTML = '<option value="">' + @json($sectionBlank ?? __('All sections')) + '</option>';
        (data[c.value] || []).forEach(x => {
            const o = new Option(x.name, x.id); if (keep && String(x.id) === current) o.selected = true; s.add(o);
        });
    };
    c.addEventListener('change', () => { fill(false); @if ($submit) c.form.submit(); @endif });
    @if ($submit) s.addEventListener('change', () => s.form.submit()); @endif
    fill(true);
})();
</script>
