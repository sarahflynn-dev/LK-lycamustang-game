{{-- A name on the Genetics page: a dot in the color of its rarity, then the name, linked to its trait if there is one --}}
@php $trait = $traits[App\Helpers\Genetics::traitName($label)] ?? null; @endphp
@if ($trait)
    @if ($trait['rarity'])
        <i class="fas fa-circle rarity-dot" style="color: #{{ $trait['rarity']->color ?: '3e3632' }};" role="img" aria-label="{{ $trait['rarity']->name }}" data-toggle="tooltip" title="{{ $trait['rarity']->name }}"></i>
    @endif
    <a href="{{ $trait['url'] }}">{{ $label }}</a>
@else
    {{ $label }}
@endif
