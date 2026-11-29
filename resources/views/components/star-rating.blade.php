@props(['value', 'size' => 16])
@php $rounded = round($value * 2) / 2; @endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-0.5']) }} role="img" aria-label="Rating {{ $value }} dari 5">
    @foreach (range(1, 5) as $i)
        @php $fill = $rounded >= $i ? 100 : ($rounded >= $i - 0.5 ? 50 : 0); @endphp
        <span class="relative inline-block" style="width: {{ $size }}px; height: {{ $size }}px">
            <x-ui-icon name="star" class="absolute inset-0 text-line" fill="currentColor" stroke-width="0" style="width: {{ $size }}px; height: {{ $size }}px" />
            @if ($fill)
                <span class="absolute inset-0 overflow-hidden" style="width: {{ $fill }}%">
                    <x-ui-icon name="star" class="text-bud" fill="currentColor" stroke-width="0" style="width: {{ $size }}px; height: {{ $size }}px" />
                </span>
            @endif
        </span>
    @endforeach
</span>
