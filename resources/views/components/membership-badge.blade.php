{{-- Free / Premium badge. level: App\Enums\Membership\MembershipLevel --}}
@props(['level'])
@if ($level === \App\Enums\Membership\MembershipLevel::Premium)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-[#f6d58a] to-bud px-3 py-1 text-xs font-bold tracking-wide text-[#4a3108] uppercase shadow-soft ring-1 ring-bud/40']) }}>
        <x-ui-icon name="crown" class="h-3.5 w-3.5" /> Premium Member
    </span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full bg-canvas px-3 py-1 text-xs font-semibold tracking-wide text-ink/70 uppercase ring-1 ring-line']) }}>
        <x-ui-icon name="leaf" class="h-3.5 w-3.5 text-brand" /> Free Member
    </span>
@endif
