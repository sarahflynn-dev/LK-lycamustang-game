@extends('admin.layout')

@section('admin-title')
    Character Creators
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', 'Character Creators' => 'admin/data/creators']) !!}

    <h1>Character Creators</h1>

    <p>Character creators let members build a picture from layers you upload: choose a part from each group (hair, shirt...), pick colours, and save the picture to use on one of their characters (Handlers).</p>
    <p>A creator is made of <strong>layer groups</strong> (one part of the picture each), each with <strong>options</strong> (the choices for that part), each made of <strong>layers</strong> (the images). Drag to sort; the order here is the order members see.</p>

    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/data/creators/create') }}"><i class="fas fa-plus"></i> Create New Creator</a></div>

    @if (!count($creators))
        <p>No character creators found.</p>
    @else
        <table class="table table-sm">
            <tbody id="sortable" class="sortable">
                @foreach ($creators as $creator)
                    <tr class="sort-item" data-id="{{ $creator->id }}">
                        <td>
                            <a class="fas fa-arrows-alt-v handle mr-3" href="#"></a>
                            <a href="{{ $creator->url }}">{{ $creator->name }}</a>
                            @if (!$creator->is_visible)
                                <i class="fas fa-eye-slash ml-1" data-toggle="tooltip" title="Hidden from members"></i>
                            @endif
                            <span class="text-muted small ml-1">{{ $creator->layer_groups_count }} group{{ $creator->layer_groups_count == 1 ? '' : 's' }}</span>
                        </td>
                        <td class="text-right"><a href="{{ url('admin/data/creators/edit/' . $creator->id) }}" class="btn btn-primary">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @include('admin.creators._sort_form', ['url' => 'admin/data/creators/sort', 'label' => 'Save Order'])
    @endif
@endsection

@section('scripts')
    @parent
    @include('admin.creators._sort_js')
@endsection
