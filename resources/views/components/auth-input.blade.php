{{-- Icon input for the login/register frame. Password fields follow the `show` flag of the surrounding x-data. --}}
@props(['name', 'label', 'icon', 'type' => 'text', 'hint' => null])
@php $secret = $type === 'password'; @endphp
<div>
    <label for="{{ $name }}" class="label">{{ $label }} @if($attributes->has('required'))<span class="text-clay-500">*</span>@endif</label>
    <div class="auth-field {{ $type === 'textarea' ? 'is-area' : '' }}">
        <x-icon :name="$icon" class="size-5 shrink-0" />
        @if ($type === 'textarea')
            <textarea id="{{ $name }}" name="{{ $name }}" rows="2" {{ $attributes }} @error($name) aria-invalid="true" @enderror>{{ old($name) }}</textarea>
        @else
            <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" @if($secret) :type="show ? 'text' : 'password'" @else value="{{ old($name) }}" @endif {{ $attributes }} @error($name) aria-invalid="true" @enderror>
        @endif
        @if ($secret)
            <button type="button" class="auth-eye" @click="show = ! show" :aria-pressed="show" aria-label="পাসওয়ার্ড দেখান বা লুকান">
                <x-icon name="eye" class="size-5" x-show="! show" />
                <x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
            </button>
        @endif
    </div>
    @if ($hint)<p class="mt-1 text-xs text-ink/50">{{ $hint }}</p>@endif
    @error($name)<p class="error">{{ $message }}</p>@enderror
</div>
