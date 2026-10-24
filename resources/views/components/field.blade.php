@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'options' => null, 'required' => false, 'hint' => null, 'rows' => 3, 'placeholder' => null, 'blank' => null, 'id' => null])
@php
    $key = rtrim(preg_replace('/\[(.*?)\]/', '.$1', $name), '.');
    $val = old($key, $value);
    $id = $id ?? 'f_'.str_replace(['[', ']', '.'], '_', $name);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}@if ($required)<span class="text-red-400"> *</span>@endif</label>@endif

    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" class="input" @required($required) {{ $attributes->except('class') }}>
            @if ($blank !== null)<option value="">{{ $blank }}</option>@endif
            @foreach ($options as $k => $text)
                <option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="input resize-y" placeholder="{{ $placeholder }}" @required($required) {{ $attributes->except('class') }}>{{ $val }}</textarea>
    @elseif ($type === 'file')
        <input id="{{ $id }}" type="file" name="{{ $name }}" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-sm file:font-bold file:text-brand" {{ $attributes->except('class') }}>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : $val }}" class="input" placeholder="{{ $placeholder }}" @required($required) {{ $attributes->except('class') }}>
    @endif

    @if ($hint)<p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>@endif
    @error($key)<p class="err">{{ $message }}</p>@enderror
</div>
