@extends('admin.layout')

@section('admin-title') Location types @endsection

@section('admin-content')
{!! breadcrumbs(['Admin Panel' => 'admin', 'Locations' => 'admin/world/locations']) !!}

<div class="float-right mb-3">
    <a class="btn btn-primary" href="{{ url('admin/world/location-types') }}"><i class="fas fa-folder mr-2"></i> Location Types</a>
    @if(count($types))
        <a class="btn btn-primary" href="{{ url('admin/world/locations/create') }}"><i class="fas fa-plus mr-2"></i> Create New Location</a>
    @endif
</div>
<h1>Locations</h1>

<p class="mb-0" style="clear:both;">Locations are specific areas of your world. <strong>eg. Canada, Europe, Las Vegas.</strong></p>
<p>The sorting order reflects the order in which the locations will be listed on the location index. A location's parent is the place it's inside, such as Canada for Ontario. Locations are listed under their parents, so drag to reorder, and use the Parent menu to move one somewhere else.</p>


@if(!count($types))
    <div class="alert alert-warning">You will need to create a location type before you can create any locations, as type is required.</div>
@endif

@if(!count($locations))
    <p>No locations found.</p>
@else
    {!! Form::open(['url' => 'admin/world/locations/update', 'id' => 'locationsForm', 'autocomplete' => 'off']) !!}
    <table class="table table-sm type-table nested-list">
        <thead>
            <tr>
                <th>Location</th>
                <th class="w-50">Parent</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="sortable" class="sortable">
            @foreach($locations as $location)
                <tr class="sort-item" data-id="{{ $location->id }}" data-parent="{{ $location->parent_id }}">
                    <td>
                        <div class="nested-name">
                        <a class="fas fa-arrows-alt-v handle mr-3" href="#"></a>
                        <a href={!! $location->url !!} @if($location->thumb_extension) data-toggle="tooltip" title="<img src='{{$location->thumbUrl}}' style='max-width:100px;' class='my-1'/><br> {{ucfirst($location->style)}} " @endif />{{ $location->name }}</a>
                        </div>
                    </td>
                    <td>
                        {{-- The script below adds the other locations, and only sends the parents that were changed --}}
                        <select class="form-control form-control-sm location-parent" data-id="{{ $location->id }}" aria-label="Parent of {{ $location->name }}">
                            @if($parent = $locations->firstWhere('id', $location->parent_id))
                                <option value="{{ $parent->id }}" selected>{{ $parent->name }}</option>
                            @else
                                <option value="" selected>None (top level)</option>
                            @endif
                        </select>
                    </td>
                    <td class="text-right">
                        <a href="{{ url('admin/world/locations/edit/'.$location->id) }}" class="btn btn-primary">Edit</a>
                    </td>
                </tr>
            @endforeach
        </tbody>

    </table>
    <div class="mb-4">
        {!! Form::hidden('sort', '', ['id' => 'sortableOrder']) !!}
        {!! Form::submit('Save Order & Parents', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}
@endif

@endsection

@section('scripts')
@parent
<script>

$( document ).ready(function() {
    $('.handle').on('click', function(e) {
        e.preventDefault();
    });
    $( "#sortable" ).sortable({
        items: '.sort-item',
        handle: ".handle",
        placeholder: "sortable-placeholder",
        stop: nest,
        create: nest
    });

    // List each location under its parent and indent it, keeping the order within each parent.
    // Dragging a location brings everything inside it along
    function nest() {
        var $list = $('#sortable');
        var rows = $list.children('.sort-item').get();
        var ids = rows.map(function(row) { return row.dataset.id; });
        var placed = {};

        function place(row, depth) {
            if (placed[row.dataset.id]) return;
            placed[row.dataset.id] = true;
            row.style.setProperty('--depth', Math.min(depth, 6));
            $(row).toggleClass('nested-row', depth > 0).toggleClass('nested-top', depth === 0).appendTo($list);
            rows.forEach(function(child) {
                if (child.dataset.parent === row.dataset.id) place(child, depth + 1);
            });
        }
        rows.forEach(function(row) {
            if (ids.indexOf(row.dataset.parent) < 0) place(row, 0);
        });
        rows.forEach(function(row) { place(row, 0); });
        $('#sortableOrder').val($list.children('.sort-item').map(function() { return this.dataset.id; }).get().join(','));
    }
    $( "#sortable .handle" ).disableSelection();

    // Fill each parent menu with every other location
    var locations = @json($locations->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->map->only('id', 'name')->values());
    $('.location-parent').each(function() {
        var select = this;
        var saved = select.value;
        $(select).empty().append(new Option('None (top level)', ''));
        locations.forEach(function(location) {
            if (location.id != select.dataset.id) select.add(new Option(location.name, location.id));
        });
        select.value = saved;
        $(select).on('change', function() {
            if (select.value === saved) select.removeAttribute('name');
            else select.name = 'parents[' + select.dataset.id + ']';
            $(select).toggleClass('is-changed', select.value !== saved).toggleClass('is-top', !select.value);
        }).toggleClass('is-top', !saved);
    });
});
</script>
@endsection