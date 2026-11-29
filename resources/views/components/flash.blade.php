{{-- Success message from session('status'). --}}
@if (session('status'))
    <div role="status" {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-xl border border-brand/15 bg-brand-soft px-4 py-3 text-sm text-brand-dark']) }}>
        <x-ui-icon name="circle-check" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-brand" />
        <p>{{ session('status') }}</p>
    </div>
@endif
