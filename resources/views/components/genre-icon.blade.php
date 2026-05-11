@props(['icon' => 'film'])

@php
    $iconName = $icon ? 'heroicon-o-' . $icon : 'heroicon-o-film';
@endphp

@php
    try {
@endphp
        <x-dynamic-component :component="$iconName" {{ $attributes }} />
@php
    } catch (\Throwable $e) {
@endphp
        <x-dynamic-component :component="'heroicon-o-film'" {{ $attributes }} />
@php
    }
@endphp
