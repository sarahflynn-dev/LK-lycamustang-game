@extends('admin.layout')

@section('admin-title')
    Character Creators
@endsection

@section('admin-content')
    {!! breadcrumbs([
        'Admin Panel' => 'admin',
        'Character Creators' => 'admin/data/creators',
        $creator->name => 'admin/data/creators/edit/' . $creator->id,
        $group->name => 'admin/data/creators/layergroup/edit/' . $group->id,
        ($option->id ? 'Edit' : 'Create') . ' Option' => $option->id ? 'admin/data/creators/layeroption/edit/' . $option->id : 'admin/data/creators/layeroption/create/' . $group->id,
    ]) !!}

    <h1>{{ $option->id ? 'Edit' : 'Create' }} Option
        @if ($option->id)
            <a href="#" class="btn btn-danger float-right delete-button" data-url="{{ url('admin/data/creators/layeroption/delete/' . $option->id) }}" data-title="Delete Option">Delete</a>
        @endif
    </h1>
    <p>In <a href="{{ url('admin/data/creators/edit/' . $creator->id) }}">{{ $creator->name }}</a> &rsaquo; <a href="{{ $group->editUrl }}">{{ $group->name }}</a>. An option is one choice for this part, such as one hairstyle.</p>

    {!! Form::open(['url' => $option->id ? 'admin/data/creators/layeroption/edit/' . $option->id : 'admin/data/creators/layeroption/create/' . $group->id]) !!}

    <div class="form-group">
        {!! Form::label('name', 'Name') !!}
        {!! Form::text('name', old('name', $option->name), ['class' => 'form-control']) !!}
    </div>

    <div class="form-group">
        {!! Form::label('description', 'Description (Optional)') !!}
        {!! Form::textarea('description', old('description', $option->description), ['class' => 'form-control wysiwyg']) !!}
    </div>

    <div class="text-right">
        {!! Form::submit($option->id ? 'Save' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if ($option->id)
        <hr>
        <h3>Layers
            <a href="#" class="btn btn-sm btn-outline-primary float-right" id="add-layer"><i class="fas fa-plus"></i> Add Layer</a>
        </h3>
        <p>Upload transparent PNG (or GIF) images, all the same size, so they line up when stacked. Every layer in this creator must be the same size.</p>
        <ul class="small">
            <li><strong>Colour layers</strong> are drawn in pure white (#FFFFFF), with grey shading if you like. Members pick a colour for each one.</li>
            <li><strong>Detail layers</strong> are optional markings, also white. Members pick one of them (or none) and its colour.</li>
            <li><strong>Lines</strong> are the linework (or finished art that can't be recoloured). One per option, always drawn on top.</li>
        </ul>

        @if (!$option->layers->count())
            <p class="text-muted">No layers yet.</p>
        @else
            <div class="row">
                <div class="col-md-7">
                    <table class="table table-sm">
                        <tbody id="sortable" class="sortable">
                            @foreach ($option->layers->sortByDesc('sort') as $layer)
                                <tr class="sort-item" data-id="{{ $layer->id }}">
                                    <td class="align-middle">
                                        <a class="fas fa-arrows-alt-v handle mr-2" href="#"></a>
                                        @if ($layer->imageUrl)
                                            <img src="{{ $layer->imageUrl }}" class="creator-layer-thumb mr-2" alt="">
                                        @endif
                                        {{ $layer->name }}
                                        <span class="badge badge-secondary ml-1">{{ ['color' => 'Colour', 'detail' => 'Detail', 'lines' => 'Lines'][$layer->type] ?? $layer->type }}</span>
                                    </td>
                                    <td class="text-right align-middle"><a href="#" class="btn btn-primary btn-sm edit-layer" data-id="{{ $layer->id }}">Edit</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @include('admin.creators._sort_form', ['url' => 'admin/data/creators/layeroption/' . $option->id . '/layers/sort', 'label' => 'Save Layer Order'])
                    <p class="small text-muted">The top of this list is drawn on top. Lines are always on top whatever their place.</p>
                </div>
                <div class="col-md-5">
                    <h5>Preview</h5>
                    <div class="creator-stage creator-stage-sm creator-admin-preview">
                        @foreach ($option->layers->where('type', '!=', 'lines')->where('type', '!=', 'detail') as $layer)
                            <img src="{{ $layer->imageUrl }}" alt="">
                        @endforeach
                        @foreach ($option->layers->where('type', 'detail')->take(1) as $layer)
                            <img src="{{ $layer->imageUrl }}" alt="">
                        @endforeach
                        @foreach ($option->layers->where('type', 'lines') as $layer)
                            <img src="{{ $layer->imageUrl }}" alt="">
                        @endforeach
                    </div>
                    <div class="small text-muted">Uncoloured, with the first detail layer.</div>
                </div>
            </div>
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
        $('#add-layer').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url('admin/data/creators/layer/create/' . $option->id) }}", 'Add Layer');
        });
        $('.edit-layer').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url('admin/data/creators/layer/edit') }}/" + $(this).data('id'), 'Edit Layer');
        });
    </script>
@endsection
