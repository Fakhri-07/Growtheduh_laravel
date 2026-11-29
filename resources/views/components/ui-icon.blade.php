{{-- Lucide icon by name, e.g. <x-ui-icon name="arrow-right" class="h-4 w-4" /> --}}
@props(['name'])
<x-dynamic-component :component="'lucide-'.$name" {{ $attributes->merge(['aria-hidden' => 'true', 'stroke-width' => '1.75']) }} />
