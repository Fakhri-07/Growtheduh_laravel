{{-- Submit button that shows a spinner while the form is sending (forms with data-loading-form). --}}
@props(['loading' => 'Memproses…'])
<button type="submit" data-loading-text="{{ $loading }}" {{ $attributes->merge(['class' => 'btn-primary']) }}>
    <svg data-spinner hidden class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3" />
        <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
    </svg>
    <span data-label class="inline-flex items-center gap-2">{{ $slot }}</span>
</button>
