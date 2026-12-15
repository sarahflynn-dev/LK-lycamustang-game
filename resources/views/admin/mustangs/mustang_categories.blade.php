@extends('admin.layout')

@section('admin-title')
    Mustang Categories
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Mustang Categories' => 'admin/data/mustang-categories']) !!}

    <h1>Mustang Categories</h1>

    <p>This is a list of mustang categories that will be used to classify mustangs. Creating mustang categories is entirely optional, but recommended for organisational purposes.</p>
    <p>The sorting order reflects the order in which the mustang categories will be displayed on the world pages.</p>

    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/data/mustang-categories/create') }}"><i class="fas fa-plus"></i> Create New Mustang Category</a></div>
    @if (!count($categories))
        <p>No mustang categories found.</p>
    @else
        <table class="table table-sm category-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Code</th>
                    <th>Sub Masterlist</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="sortable" class="sortable">
                @foreach ($categories as $category)
                    <tr class="sort-item" data-id="{{ $category->id }}">
                        <td>
                            <a class="fas fa-arrows-alt-v handle mr-3" href="#"></a>
                            @if (!$category->is_visible)
                                <i class="fas fa-eye-slash mr-1"></i>
                            @endif
                            {!! $category->displayName !!}
                        </td>
                        <td>
                            {{ $category->code }}
                        </td>
                        <td>
                            @if (isset($category->sublist->name))
                                {{ $category->sublist->name }}
                            @else
                                --
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ url('admin/data/mustang-categories/edit/' . $category->id) }}" class="btn btn-primary">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>

        </table>
        <div class="mb-4">
            {!! Form::open(['url' => 'admin/data/mustang-categories/sort']) !!}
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
                mustangs: '.sort-item',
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
