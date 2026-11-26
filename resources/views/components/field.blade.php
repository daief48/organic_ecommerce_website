{{-- <x-field name="title" label="শিরোনাম" :value="$model->title" type="text|number|date|textarea|select|file|password" /> --}}
@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'options' => [], 'placeholder' => null, 'hint' => null])
@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $current = $type === 'password' || $type === 'file' ? null : old($key, $value);
    if ($current instanceof \DateTimeInterface) $current = $current->format('Y-m-d');
@endphp
<div>
    @if ($label)
        <label for="{{ $key }}" class="label">{{ $label }} @if($attributes->has('required'))<span class="text-clay-500">*</span>@endif</label>
    @endif
    @if ($type === 'textarea')
        <textarea id="{{ $key }}" name="{{ $name }}" placeholder="{{ $placeholder }}" {{ $attributes->merge(['class' => 'input']) }}>{{ $current }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $key }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'input']) }}>
            @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
    @else
        <input id="{{ $key }}" type="{{ $type }}" name="{{ $name }}" @if($type !== 'file') value="{{ $current }}" @endif placeholder="{{ $placeholder }}" {{ $attributes->merge(['class' => 'input']) }}>
    @endif
    @if ($hint)<p class="mt-1 text-xs text-ink/50">{{ $hint }}</p>@endif
    @error($key)<p class="error">{{ $message }}</p>@enderror
</div>
