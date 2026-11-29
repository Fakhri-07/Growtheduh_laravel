{{-- Site chrome icon from the central registry (App\Support\Nav::icon). --}}
@props(['name'])
<x-ui-icon :name="\App\Support\Nav::icon($name)" {{ $attributes }} />
