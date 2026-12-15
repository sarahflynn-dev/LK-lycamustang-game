@extends('admin.layout')

@section('admin-title')
    Character Creators
@endsection

@section('admin-content')
    {!! breadcrumbs([
        'Admin Panel' => 'admin',
        'Character Creators' => 'admin/data/creators',
        ($creator->id ? 'Edit' : 'Create') . ' Creator' => $creator->id ? 'admin/data/creators/edit/' . $creator->id : 'admin/data/creators/create',
    ]) !!}

    <h1>{{ $creator->id ? 'Edit' : 'Create' }} Character Creator
        @if ($creator->id)
            <a href="#" class="btn btn-danger float-right delete-button" data-url="{{ url('admin/data/creators/delete/' . $creator->id) }}" data-title="Delete Character Creator">Delete</a>
            <a href="{{ $creator->url }}" class="btn btn-outline-primary float-right mr-2">Open</a>
        @endif
    </h1>

    {!! Form::open(['url' => $creator->id ? 'admin/data/creators/edit/' . $creator->id : 'admin/data/creators/create', 'files' => true]) !!}

    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('name', 'Name') !!}
            {!! Form::text('name', old('name', $creator->name), ['class' => 'form-control']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('artist_credit', 'Art Credit (Optional)') !!} {!! add_help('Who drew the layers. Filled in as the Artist when a member uses a picture on a character.') !!}
            {!! Form::text('artist_credit', old('artist_credit', $creator->artist_credit), ['class' => 'form-control', 'maxlength' => 100]) !!}
        </div>
    </div>

    <h5>Cost of Saving a Picture</h5>
    <p class="small text-muted">Playing with the creator is always free. This is what saving a finished picture costs: a currency or an item, not both. Leave the cost at 0 for free.</p>
    <div class="row">
        <div class="col-md-4 form-group">
            {!! Form::label('cost', 'Cost') !!}
            {!! Form::number('cost', old('cost', $creator->cost ?? 0), ['class' => 'form-control', 'min' => 0]) !!}
        </div>
        <div class="col-md-4 form-group">
            {!! Form::label('currency_id', 'Currency') !!}
            {!! Form::select('currency_id', $currencies, old('currency_id', $creator->currency_id), ['class' => 'form-control']) !!}
        </div>
        <div class="col-md-4 form-group">
            {!! Form::label('item_id', 'Or Item') !!}
            {!! Form::select('item_id', $items, old('item_id', $creator->item_id), ['class' => 'form-control selectize']) !!}
        </div>
    </div>

    <div class="form-group">
        @if ($creator->imageUrl)
            <img src="{{ $creator->imageUrl }}" class="float-left mr-3 mb-2" style="max-width: 120px; max-height: 120px;" alt="">
        @endif
        {!! Form::label('image', 'Cover Image (Optional)') !!} {!! add_help('Shown in the list of creators.') !!}
        <div>{!! Form::file('image') !!}</div>
        @if ($creator->imageUrl)
            <div class="form-check">
                {!! Form::checkbox('remove_image', 1, false, ['class' => 'form-check-input', 'id' => 'remove_image']) !!}
                {!! Form::label('remove_image', 'Remove current image', ['class' => 'form-check-label']) !!}
            </div>
        @endif
    </div>
    <div class="clearfix"></div>

    <div class="form-group">
        {!! Form::label('description', 'Description (Optional)') !!}
        {!! Form::textarea('description', old('description', $creator->description), ['class' => 'form-control wysiwyg']) !!}
    </div>

    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::checkbox('is_visible', 1, $creator->id ? $creator->is_visible : 0, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
            {!! Form::label('is_visible', 'Visible', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Off: only staff who edit data can see it. Keep it off while you add layers.') !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::checkbox('allow_character_creation', 1, $creator->allow_character_creation, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
            {!! Form::label('allow_character_creation', 'Allow Saving Pictures', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Off: members can play with it but not save pictures or use them on characters.') !!}
        </div>
    </div>

    <div class="text-right">
        {!! Form::submit($creator->id ? 'Save' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if ($creator->id)
        <hr>
        <h3>Layer Groups
            <a href="{{ url('admin/data/creators/layergroup/create/' . $creator->id) }}" class="btn btn-sm btn-outline-primary float-right"><i class="fas fa-plus"></i> Add Layer Group</a>
        </h3>
        <p>Each group is one part of the picture, such as body, hair or shirt. <strong>The top of this list is drawn on top</strong> of the picture, the bottom at the back. Members choose one option per group.</p>
        @if (!$creator->layerGroups->count())
            <p class="text-muted">No layer groups yet.</p>
        @else
            <table class="table table-sm">
                <tbody id="sortable" class="sortable">
                    @foreach ($creator->layerGroups->sortByDesc('sort') as $group)
                        <tr class="sort-item" data-id="{{ $group->id }}">
                            <td>
                                <a class="fas fa-arrows-alt-v handle mr-3" href="#"></a>
                                {{ $group->name }}
                                @if ($group->is_mandatory)
                                    <span class="badge badge-secondary ml-1">Required</span>
                                @endif
                                <span class="text-muted small ml-1">{{ $group->layerOptions->count() }} option{{ $group->layerOptions->count() == 1 ? '' : 's' }}</span>
                            </td>
                            <td class="text-right"><a href="{{ $group->editUrl }}" class="btn btn-primary btn-sm">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.creators._sort_form', ['url' => 'admin/data/creators/' . $creator->id . '/layergroup/sort', 'label' => 'Save Group Order'])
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
        $('.selectize').selectize();
    </script>
@endsection
