{{-- Inline validation message: <x-field-error name="email" bag="updateProfile" /> --}}
@props(['name', 'bag' => 'default'])
@php $message = $errors->getBag($bag)->first($name); @endphp
@if ($message)
    <p id="{{ $name }}-error" {{ $attributes->merge(['class' => 'mt-1.5 flex items-start gap-1.5 text-sm text-danger']) }}>
        <x-ui-icon name="circle-alert" class="mt-0.5 h-4 w-4 shrink-0" />
        <span>{{ $message }}</span>
    </p>
@endif
