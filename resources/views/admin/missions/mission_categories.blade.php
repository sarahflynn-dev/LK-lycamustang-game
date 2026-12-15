@extends('admin.layout')

@section('admin-title')
    Mission Categories
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Mission Categories' => 'admin/data/mission-categories']) !!}

    <h1>Mission Categories</h1>

    <p>This is a list of mission categories that will be used to classify missions on the missions page. Creating mission categories is entirely optional, but recommended if you need to sort missions for mod work division, for example. The submission
        approval
        queue page can be sorted by mission category.</p>
    <p>The sorting order reflects the order in which the mission categories will be displayed on the missions page.</p>

    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/data/mission-categories/create') }}"><i class="fas fa-plus"></i> Create New Mission Category</a></div>
    @if (!count($categories))
        <p>No mission categories found.</p>
    @else
        <table class="table table-sm category-table">
            <tbody id="sortable" class="sortable">
                @foreach ($categories as $category)
                    <tr class="sort-mission" data-id="{{ $category->id }}">
                        <td>
                            <a class="fas fa-arrows-alt-v handle mr-3" href="#"></a>
                            {!! $category->displayName !!}
                        </td>
                        <td class="text-right">
                            <a href="{{ url('admin/data/mission-categories/edit/' . $category->id) }}" class="btn btn-primary">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>

        </table>
        <div class="mb-4">
            {!! Form::open(['url' => 'admin/data/mission-categories/sort']) !!}
            {!! Form::hidden('sort', '', ['id' => 'sortableOrder']) !!}
            {!! Form::submit('Save Order', ['class' => 'btn btn-primary']) !!}
            {!! Form::close() !!}
        </div>
    @endif

@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            $('.handle').on('click', function(e) {
                e.preventDefault();
            });
            $("#sortable").sortable({
                missions: '.sort-mission',
                handle: ".handle",
                placeholder: "sortable-placeholder",
                stop: function(event, ui) {
                    $('#sortableOrder').val($(this).sortable("toArray", {
                        attribute: "data-id"
                    }));
                },
                create: function() {
                    $('#sortableOrder').val($(this).sortable("toArray", {
                        attribute: "data-id"
                    }));
                }
            });
            $("#sortable").disableSelection();
        });
    </script>
@endsection
