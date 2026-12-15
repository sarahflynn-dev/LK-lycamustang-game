@extends('admin.layout')

@section('admin-title')
    Character Creators
@endsection

@section('admin-content')
    {!! breadcrumbs([
        'Admin Panel' => 'admin',
        'Character Creators' => 'admin/data/creators',
        $creator->name => 'admin/data/creators/edit/' . $creator->id,
        ($group->id ? 'Edit' : 'Create') . ' Layer Group' => $group->id ? 'admin/data/creators/layergroup/edit/' . $group->id : 'admin/data/creators/layergroup/create/' . $creator->id,
    ]) !!}

    <h1>{{ $group->id ? 'Edit' : 'Create' }} Layer Group
        @if ($group->id)
            <a href="#" class="btn btn-danger float-right delete-button" data-url="{{ url('admin/data/creators/layergroup/delete/' . $group->id) }}" data-title="Delete Layer Group">Delete</a>
        @endif
    </h1>
    <p>In <a href="{{ url('admin/data/creators/edit/' . $creator->id) }}">{{ $creator->name }}</a>. A layer group is one part of the picture, such as hair.</p>

    {!! Form::open(['url' => $group->id ? 'admin/data/creators/layergroup/edit/' . $group->id : 'admin/data/creators/layergroup/create/' . $creator->id]) !!}

    <div class="form-group">
        {!! Form::label('name', 'Name') !!}
        {!! Form::text('name', old('name', $group->name), ['class' => 'form-control']) !!}
    </div>

    <div class="form-group">
        {!! Form::label('description', 'Description (Optional)') !!}
        {!! Form::textarea('description', old('description', $group->description), ['class' => 'form-control wysiwyg']) !!}
    </div>

    <div class="form-group">
        {!! Form::checkbox('is_mandatory', 1, $group->is_mandatory, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
        {!! Form::label('is_mandatory', 'Required', ['class' => 'form-check-label ml-3']) !!} {!! add_help('On: members must pick one of its options (the first is chosen to start). Off: they can choose None, which is the starting choice.') !!}
    </div>

    <div class="text-right">
        {!! Form::submit($group->id ? 'Save' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if ($group->id)
        <hr>
        <h3>Options
            <a href="{{ url('admin/data/creators/layeroption/create/' . $group->id) }}" class="btn btn-sm btn-outline-primary float-right"><i class="fas fa-plus"></i> Add Option</a>
        </h3>
        <p>The choices for this part, such as different hairstyles, in the order members see them.</p>
        @if (!$group->layerOptions->count())
            <p class="text-muted">No options yet.</p>
        @else
            <table class="table table-sm">
                <tbody id="sortable" class="sortable">
                    @foreach ($group->layerOptions as $option)
                        <tr class="sort-item" data-id="{{ $option->id }}">
                            <td>
                                <a class="fas fa-arrows-alt-v handle mr-3" href="#"></a>
                                {{ $option->name }}
                                <span class="text-muted small ml-1">{{ $option->layers->count() }} layer{{ $option->layers->count() == 1 ? '' : 's' }}</span>
                                @if (!$option->layers->where('type', 'lines')->count() && !$option->layers->where('type', 'color')->count())
                                    <span class="badge badge-warning ml-1">No layers</span>
                                @endif
                            </td>
                            <td class="text-right"><a href="{{ $option->editUrl }}" class="btn btn-primary btn-sm">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.creators._sort_form', ['url' => 'admin/data/creators/layergroup/' . $group->id . '/options/sort', 'label' => 'Save Option Order'])
        @endif
    @endif
@endsection

@section('scripts')
    @parent
    @include('admin.creators._sort_js')
    <script>
        $('.delete-button').on('click', function(e) {
            e.preventDefault();
            loadModal($(this).data('url'), $(this).data('title'));
        });
    </script>
@endsection
