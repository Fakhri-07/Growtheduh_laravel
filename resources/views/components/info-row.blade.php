{{-- One label/value line in a dashboard info card. --}}
@props(['icon', 'label'])
<div class="flex items-start gap-3 py-3">
    <x-ui-icon :name="$icon" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-brand" />
    <div class="min-w-0">
        <dt class="text-xs font-medium tracking-wide text-muted uppercase">{{ $label }}</dt>
        <dd class="mt-0.5 break-words text-sm text-ink">{{ $slot }}</dd>
    </div>
</div>
