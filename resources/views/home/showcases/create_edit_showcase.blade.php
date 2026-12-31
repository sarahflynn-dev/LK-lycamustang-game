@extends('home.showcases.layout')

@section('showcases-title')
    {{ $showcase->id ? 'Edit ' . $showcase->name : 'New' }}
@endsection

@section('showcases-content')
    {!! breadcrumbs([
        'My ' . ucfirst(__('showcase.showcases')) => __('showcase.showcases'),
        ($showcase->id ? 'Edit ' : 'New ') . ucfirst(__('showcase.showcase')) => $showcase->id ? __('showcase.showcases') . '/edit/' . $showcase->id : __('showcase.showcases') . '/create',
    ]) !!}

    <h1>{{ $showcase->id ? 'Edit' : 'New' }} {{ ucfirst(__('showcase.showcase')) }}
        @if ($showcase->id)
            <a href="#" class="btn btn-danger float-right delete-showcase-button">Delete</a>
            <a href="{{ $showcase->url }}" class="btn btn-outline-primary float-right mr-2">View</a>
        @endif
    </h1>
    @if ($showcase->id && $showcase->user_id != Auth::user()->id)
        <div class="alert alert-info">This is {!! $showcase->user->displayName !!}'s {{ __('showcase.showcase') }}. You can edit it as staff.</div>
    @endif

    {!! Form::open(['url' => $showcase->id ? __('showcase.showcases') . '/edit/' . $showcase->id : __('showcase.showcases') . '/create', 'files' => true]) !!}

    <div class="form-group">
        {!! Form::label('name', 'Name') !!}
        {!! Form::text('name', $showcase->name, ['class' => 'form-control', 'maxlength' => 40]) !!}
    </div>

    <div class="form-group">
        @if ($showcase->has_image)
            <img src="{{ $showcase->showcaseImageUrl }}" class="float-left mr-3 mb-2" style="max-width: 100px; max-height: 100px;" alt="">
        @endif
        {!! Form::label('image', 'Image (Optional)') !!} {!! add_help('Shown in the list of ' . __('showcase.showcases') . ' and at the top of this one.') !!}
        <div>{!! Form::file('image', ['data-crop']) !!}</div>
        <div class="text-muted small">PNG, JPG, GIF or WebP, up to 2 MB.</div>
        @if ($showcase->has_image)
            <div class="form-check">
                {!! Form::checkbox('remove_image', 1, false, ['class' => 'form-check-input', 'id' => 'remove_image']) !!}
                {!! Form::label('remove_image', 'Remove current image', ['class' => 'form-check-label']) !!}
            </div>
        @endif
    </div>
    <div class="clearfix"></div>

    <div class="form-group">
        {!! Form::label('description', 'Description (Optional)') !!}
        {!! Form::textarea('description', $showcase->description, ['class' => 'form-control wysiwyg']) !!}
    </div>

    <div class="form-group">
        {!! Form::checkbox('is_active', 1, $showcase->id ? $showcase->is_active : 1, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
        {!! Form::label('is_active', 'Visible', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Off: only you (and staff) can see it.') !!}
    </div>

    <div class="text-right">
        {!! Form::submit($showcase->id ? 'Save' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if ($showcase->id)
        <hr>
        <h3>Items
            @if ($showcase->user_id == Auth::user()->id)
                <a class="btn btn-sm btn-outline-primary float-right" href="{{ url('inventory/quickstock-' . __('showcase.showcase') . '?showcase=' . $showcase->id) }}"><i class="fas fa-plus"></i> Add Items</a>
            @endif
        </h3>

        @if ($stocks->count())
            <p>Untick an item to hide it from the display. To take items back to the inventory, choose how many to take out.</p>
            {!! Form::open(['url' => __('showcase.showcases') . '/stock/' . $showcase->id]) !!}
            {!! $stocks->render() !!}
            <table class="table table-sm showcase-stock-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="text-center" style="width: 8em;">On Display</th>
                        <th style="width: 12em;">Take Out</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($stocks as $stock)
                        <tr>
                            <td class="align-middle">
                                {!! Form::hidden('stock_id[]', $stock->id) !!}
                                @if ($stock->item->imageUrl)
                                    <img class="small-icon mr-1" src="{{ $stock->item->imageUrl }}" alt="">
                                @endif
                                {!! $stock->item->iconName !!} <span class="text-muted">×{{ $stock->quantity }}</span>
                                @if (!empty($stock->data['notes']))
                                    <i class="fas fa-sticky-note text-muted ml-1" data-toggle="tooltip" title="{{ $stock->data['notes'] }}"></i>
                                @endif
                            </td>
                            <td class="text-center align-middle">
                                {!! Form::checkbox('is_visible[' . $stock->id . ']', 1, $stock->is_visible, ['class' => 'showcase-visible-check', 'aria-label' => 'On display']) !!}
                            </td>
                            <td class="align-middle">
                                {!! Form::selectRange('quantity[' . $stock->id . ']', 0, $stock->quantity, 0, ['class' => 'form-control form-control-sm d-inline-block w-auto']) !!}
                                <span class="text-muted">of {{ $stock->quantity }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {!! $stocks->render() !!}
            <div class="text-right">
                {!! Form::submit('Update Items', ['class' => 'btn btn-primary']) !!}
            </div>
            {!! Form::close() !!}
        @else
            <div class="alert alert-light text-center">
                Nothing in here yet.
                @if ($showcase->user_id == Auth::user()->id)
                    <a href="{{ url('inventory/quickstock-' . __('showcase.showcase') . '?showcase=' . $showcase->id) }}">Add items from your inventory.</a>
                @endif
            </div>
        @endif
    @endif
@endsection

@section('scripts')
    @parent
    <script>
        $('.delete-showcase-button').on('click', function(e) {
            e.preventDefault();
            loadModal("{{ url(__('showcase.showcases') . '/delete') }}/{{ $showcase->id }}", 'Delete {{ ucfirst(__('showcase.showcase')) }}');
        });
    </script>
@endsection
