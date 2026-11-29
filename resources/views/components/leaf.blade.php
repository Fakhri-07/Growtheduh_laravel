{{-- Small decorative leaf (echoes the logo) that floats slowly. --}}
@props(['size' => 28, 'rotate' => 0, 'delay' => 0, 'duration' => 7000])
<svg aria-hidden="true" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="currentColor"
    {{ $attributes->merge(['class' => 'anim-float pointer-events-none']) }}
    style="--r: {{ $rotate }}deg; --delay: {{ $delay }}ms; --dur: {{ $duration }}ms; transform: rotate({{ $rotate }}deg)">
    <path d="M20.5 3.5C11 3.6 5.2 7.9 4.3 14.7c-.2 1.4 0 2.8.5 4.1L3 20.6l1.1 1.1 1.9-1.9c1.2.5 2.6.7 4 .5 6.8-.9 10.9-6.7 10.5-16.8ZM9.7 18.6c-1 .1-2-.1-2.8-.4l7.5-7.5-1.1-1.1-7.5 7.5c-.3-.9-.5-1.8-.4-2.8.7-5.2 4.8-8.6 12.5-9.1-.4 7.8-3.7 12.7-8.2 13.4Z" />
</svg>
