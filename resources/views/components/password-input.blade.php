{{-- Password field with show/hide toggle (resources/js/app.js → initPasswordToggles). --}}
@props(['name' => 'password', 'id' => null, 'label' => 'Kata sandi', 'autocomplete' => 'current-password', 'bag' => 'default', 'hint' => null])
@php
    $id ??= $name;
    $invalid = $errors->getBag($bag)->has($name);
@endphp
<div>
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    <div class="relative" data-password>
        <input id="{{ $id }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}" required
            @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
            {{ $attributes->merge(['class' => 'input pr-12'.($invalid ? ' border-danger' : '')]) }}>
        <button type="button" data-password-toggle aria-controls="{{ $id }}" aria-pressed="false" aria-label="Tampilkan kata sandi"
            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-muted transition-colors hover:text-brand-dark">
            <span data-eye-open><x-ui-icon name="eye" class="h-[18px] w-[18px]" /></span>
            <span data-eye-closed hidden><x-ui-icon name="eye-off" class="h-[18px] w-[18px]" /></span>
        </button>
    </div>
    @if ($hint)
        <p class="hint">{{ $hint }}</p>
    @endif
    <x-field-error :name="$name" :bag="$bag" />
</div>
