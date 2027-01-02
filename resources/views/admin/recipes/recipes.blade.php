@extends('admin.layout')

@section('admin-title')
    Recipes
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Recipes' => 'admin/data/recipes']) !!}

    <h1>Recipes</h1>

    <p>Recipes let members turn items and currency into rewards. A recipe can be known by everyone, or need unlocking first: through <a href="{{ url('admin/grants/recipes') }}">Recipe Grants</a>, as a box, mission or submission reward, or from an item with the Recipe tag.</p>

    <div class="d-flex flex-wrap justify-content-between mb-3">
        {!! Form::open(['method' => 'GET', 'class' => 'form-inline']) !!}
        {!! Form::text('name', Request::get('name'), ['class' => 'form-control mr-2', 'placeholder' => 'Name', 'aria-label' => 'Name']) !!}
        @include('widgets._list_sort', ['default' => 'alpha', 'class' => 'mr-2 my-2 my-sm-0'])
        {!! Form::submit('Search', ['class' => 'btn btn-primary']) !!}
        {!! Form::close() !!}
        <a class="btn btn-primary" href="{{ url('admin/data/recipes/create') }}"><i class="fas fa-plus"></i> Create New Recipe</a>
    </div>

    @if (!count($recipes))
        <p>No recipes found.</p>
    @else
        {!! $recipes->render() !!}
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Unlocking</th>
                    <th>Unlocked by</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($recipes as $recipe)
                    <tr>
                        <td>
                            <a href="{{ $recipe->url }}">{{ $recipe->name }}</a>
                            @if (!$recipe->is_visible)
                                <i class="fas fa-eye-slash ml-1" data-toggle="tooltip" title="Hidden from members"></i>
                            @endif
                        </td>
                        <td>{!! $recipe->needs_unlocking ? '<i class="fas fa-lock"></i> Needs unlocking' : 'Known by everyone' !!}</td>
                        <td>{{ $recipe->needs_unlocking ? $recipe->users_count . ' user' . ($recipe->users_count == 1 ? '' : 's') : '-' }}</td>
                        <td class="text-right"><a href="{{ url('admin/data/recipes/edit/' . $recipe->id) }}" class="btn btn-primary btn-sm">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {!! $recipes->render() !!}
    @endif
@endsection
