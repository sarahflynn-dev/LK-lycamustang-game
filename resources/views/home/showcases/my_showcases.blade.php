@extends('home.showcases.layout')

@section('showcases-title')
    Mine
@endsection

@section('showcases-content')
    {!! breadcrumbs(['My ' . ucfirst(__('showcase.showcases')) => __('showcase.showcases')]) !!}

    <h1>My {{ ucfirst(__('showcase.showcases')) }}</h1>

    <p>{{ ucfirst(__('showcase.showcases')) }} show off items from your inventory. Items you put in one leave your inventory until you take them back out.</p>
    @if ($limit > 0)
        <p>You can make up to <strong>{{ $limit }}</strong> {{ trans_choice('showcase.showcases_', $limit) }}.</p>
    @endif

    <div class="text-right mb-3">
        @if ($showcases->count())
            <a class="btn btn-outline-primary" href="{{ url('inventory/quickstock-' . __('showcase.showcase')) }}"><i class="fas fa-plus"></i> Add Items</a>
        @endif
        @if (!$limit || $showcases->count() < $limit)
            <a class="btn btn-primary" href="{{ url(__('showcase.showcases') . '/create') }}"><i class="fas fa-plus"></i> New {{ ucfirst(__('showcase.showcase')) }}</a>
        @endif
    </div>

    @if (!$showcases->count())
        <p class="text-muted">You don't have any {{ __('showcase.showcases') }} yet.</p>
    @else
        <table class="table table-sm showcase-table">
            <tbody id="sortable" class="sortable">
                @foreach ($showcases as $showcase)
                    <tr class="sort-item" data-id="{{ $showcase->id }}">
                        <td>
                            @if ($showcases->count() > 1)
                                <a class="fas fa-arrows-alt-v handle mr-3" href="#"></a>
                            @endif
                            {!! $showcase->displayName !!}
                            <span class="text-muted small ml-1">{{ (int) $showcase->visibleStock()->sum('quantity') }} on display</span>
                        </td>
                        <td class="text-right">
                            <a href="{{ $showcase->editUrl }}" class="btn btn-primary btn-sm">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($showcases->count() > 1)
            <div class="mb-4">
                {!! Form::open(['url' => __('showcase.showcases') . '/sort']) !!}
                {!! Form::hidden('sort', '', ['id' => 'sortableOrder']) !!}
                {!! Form::submit('Save Order', ['class' => 'btn btn-primary']) !!}
                {!! Form::close() !!}
            </div>
        @endif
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
                items: '.sort-item',
                handle: ".handle",
                placeholder: "sortable-placeholder",
                stop: function(event, ui) {
                    $('#sortableOrder').val($(this).sortable("toArray", { attribute: "data-id" }));
                },
                create: function() {
                    $('#sortableOrder').val($(this).sortable("toArray", { attribute: "data-id" }));
                }
            });
        });
    </script>
@endsection
