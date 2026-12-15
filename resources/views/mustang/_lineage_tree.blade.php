{{-- Grandparents at the top, joined in pairs to the parents, joined to the mustang at the bottom --}}
@php
    $ancestors = \App\Models\Mustang\MustangLineage::display($mustang->lineage, Auth::user());
@endphp
<div class="lineage-tree" role="group" aria-label="Lineage of {{ $mustang->fullName }}">
    @foreach (['sire_sire' => 'Sire', 'sire_dam' => 'Dam', 'dam_sire' => 'Sire', 'dam_dam' => 'Dam'] as $key => $label)
        <div class="lineage-box">
            <div class="lineage-label" title="{{ \App\Models\Mustang\MustangLineage::ANCESTORS[$key] }}">{{ $label }}</div>
            {!! $ancestors[$key] ?? '<span class="text-muted">Unknown</span>' !!}
        </div>
    @endforeach
    <div class="lineage-join lineage-join-half" aria-hidden="true"></div>
    <div class="lineage-join lineage-join-half" aria-hidden="true"></div>
    @foreach (['sire' => 'Sire', 'dam' => 'Dam'] as $key => $label)
        <div class="lineage-box lineage-parent">
            <div class="lineage-label">{{ $label }}</div>
            {!! $ancestors[$key] ?? '<span class="text-muted">Unknown</span>' !!}
        </div>
    @endforeach
    <div class="lineage-join lineage-join-full" aria-hidden="true"></div>
    <div class="lineage-box lineage-self">{{ $mustang->fullName }}</div>
</div>
