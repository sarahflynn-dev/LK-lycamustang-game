@props(['name'])
{{-- A Hugeicons icon, such as <x-hugeicon name="ai-image" />. Its SVG file goes in resources/icons/hugeicons --}}
@php
    $file = resource_path('icons/hugeicons/' . basename($name) . '.svg');
    $svg = is_file($file) ? file_get_contents($file) : '';
    // Match the size and colour of the text beside it
    $svg = str_replace(['width="24" height="24"', '#141B34'], ['width="1.35em" height="1.35em"', 'currentColor'], $svg);
@endphp
<span {{ $attributes->merge(['class' => 'hugeicon mr-1']) }} aria-hidden="true">{!! $svg !!}</span>
