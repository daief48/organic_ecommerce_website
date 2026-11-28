{{-- staff only risk level: <x-fraud-badge :level="$risk['level']" :label="$risk['label']" /> --}}
@props(['level', 'label'])
@php $class = ['low' => 'badge-green', 'medium' => 'badge-yellow', 'high' => 'badge-red'][$level] ?? 'badge-gray'; @endphp
<span {{ $attributes->merge(['class' => "badge badge-dot $class"]) }}>{{ $label }}</span>
