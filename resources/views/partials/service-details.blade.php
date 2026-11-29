@php $items = $service->itemList(); $facts = $service->facts(); $factIcons = ['Biaya' => 'wallet', 'Durasi' => 'clock', 'Lokasi' => 'map-pin']; @endphp
<div class="space-y-6">
    @if ($items)
        <ul class="grid gap-2.5 sm:grid-cols-2">
            @foreach ($items as $item)
                <li class="flex items-start gap-2.5 rounded-xl bg-canvas px-4 py-3 text-[15px] text-ink/85"><x-ui-icon name="check" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-brand" />{{ $item }}</li>
            @endforeach
        </ul>
    @endif
    @if ($facts)
        <dl class="grid gap-3 sm:grid-cols-3">
            @foreach ($facts as $label => $value)
                <div class="rounded-xl border border-line p-4">
                    <dt class="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-muted uppercase"><x-ui-icon :name="$factIcons[$label]" class="h-3.5 w-3.5" /> {{ $label }}</dt>
                    <dd class="mt-1 text-sm font-medium whitespace-pre-line text-ink">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    @endif
</div>
