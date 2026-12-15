{{-- A mustang's children, from its lineage. The full list is on its children page --}}
@php
    $childrenQuery = App\Models\Mustang\MustangLineage::descendants($mustang, 1, Auth::user());
    $childrenTotal = $childrenQuery->count();
    $children = $childrenQuery
        ->with('image')
        ->limit(8)
        ->get();
@endphp
@if ($childrenTotal)
    @include('mustang._descendant_grid', ['mustangs' => $children])
    @if ($childrenTotal > $children->count())
        <div class="text-right"><a href="{{ $mustang->url . '/children' }}">View all {{ $childrenTotal }}</a></div>
    @endif
@else
    <p class="mb-0">No children yet.</p>
@endif
