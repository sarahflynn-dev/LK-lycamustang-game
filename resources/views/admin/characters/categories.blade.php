@extends('admin.layout')

@section('admin-title')
    Character Categories
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Character Categories' => 'admin/data/character-categories']) !!}

    <h1>Character Categories</h1>

    <p>Human characters are placed in these by completing missions, or by staff editing the character. To make a mission award one, set its Character Category Reward. Drag to change the order they're listed in.</p>

    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/data/character-categories/create') }}"><i class="fas fa-plus"></i> Create New Category</a></div>
    @if (!count($categories))
        <p>No character categories found.</p>
    @else
        <table class="table table-sm category-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Characters</th>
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
                        <td>{{ $category->characters_count }}</td>
                        <td class="text-right"><a href="{{ url('admin/data/character-categories/edit/' . $category->id) }}" class="btn btn-primary">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {!! Form::open(['url' => 'admin/data/character-categories/sort']) !!}
        {!! Form::hidden('sort', $categories->pluck('id')->implode(','), ['id' => 'sortableOrder']) !!}
        {!! Form::submit('Save Order', ['class' => 'btn btn-primary']) !!}
        {!! Form::close() !!}
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            $('.handle').on('click', function(e) {
                e.preventDefault();
            });
            $('#sortable').sortable({
                handle: '.handle',
                placeholder: 'sortable-placeholder',
                stop: function() {
                    $('#sortableOrder').val($(this).sortable('toArray', {
                        attribute: 'data-id'
                    }));
                }
            });
        });
    </script>
@endsection
