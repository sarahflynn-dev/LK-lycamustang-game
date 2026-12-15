@extends('admin.layout')

@section('admin-title')
    {{ ucfirst(__('dailies.dailies')) }}
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', ucfirst(__('dailies.dailies')) => 'admin/data/dailies']) !!}

    <h1>{{ ucfirst(__('dailies.dailies')) }}</h1>

    <p>{{ ucfirst(__('dailies.dailies')) }} are rewards members can collect once a day, week, month or year, by clicking a button or spinning a wheel.</p>
    <p>Drag to sort. The order here is the order on the {{ __('dailies.dailies') }} page.</p>

    <div class="text-right mb-3"><a class="btn btn-primary" href="{{ url('admin/data/dailies/create') }}"><i class="fas fa-plus"></i> Create New {{ ucfirst(__('dailies.daily')) }}</a></div>
    @if (!count($dailies))
        <p>No {{ __('dailies.dailies') }} found.</p>
    @else
        <table class="table table-sm daily-table">
            <tbody id="sortable" class="sortable">
                @foreach ($dailies as $daily)
                    <tr class="sort-item" data-id="{{ $daily->id }}">
                        <td>
                            <a class="fas fa-arrows-alt-v handle mr-3" href="#"></a>
                            {!! $daily->displayName !!}
                            <span class="badge badge-secondary ml-1">{{ $daily->type }}</span>
                            @if (!$daily->is_active)
                                <i class="fas fa-eye-slash ml-1" data-toggle="tooltip" title="Hidden from members"></i>
                            @endif
                            @if ($daily->is_timed_daily)
                                <i class="fas fa-clock ml-1" data-toggle="tooltip" title="Timed"></i>
                            @endif
                        </td>
                        <td class="text-right">
                            <a href="{{ url('admin/data/dailies/edit/' . $daily->id) }}" class="btn btn-primary">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mb-4">
            {!! Form::open(['url' => 'admin/data/dailies/sort']) !!}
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
                items: '.sort-item',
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
