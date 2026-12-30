{{-- A name on the Genetics page, linked to its trait if there is one --}}
@php $traitLink = $traits[App\Helpers\Genetics::traitName($label)] ?? null; @endphp
@if ($traitLink)
    <a href="{{ $traitLink }}">{{ $label }}</a>
@else
    {{ $label }}
@endif
