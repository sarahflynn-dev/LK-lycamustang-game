@include('mustang._lineage_tree')
@if (Auth::check() && Auth::user()->hasPower('manage_mustangs'))
    <div class="mt-3">
        <a href="#" class="btn btn-outline-info btn-sm edit-lineage" data-id="{{ $mustang->id }}"><i class="fas fa-cog"></i> Edit Lineage</a>
    </div>
@endif
