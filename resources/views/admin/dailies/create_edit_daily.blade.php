@extends('admin.layout')

@section('admin-title')
    {{ ucfirst(__('dailies.dailies')) }}
@endsection

@section('admin-content')
    {!! breadcrumbs([
        'Admin Panel' => 'admin',
        ucfirst(__('dailies.dailies')) => 'admin/data/dailies',
        ($daily->id ? 'Edit ' : 'Create ') . ucfirst(__('dailies.daily')) => $daily->id ? 'admin/data/dailies/edit/' . $daily->id : 'admin/data/dailies/create',
    ]) !!}

    <h1>{{ $daily->id ? 'Edit' : 'Create' }} {{ ucfirst(__('dailies.daily')) }}
        @if ($daily->id)
            ({!! $daily->displayName !!})
            <a href="#" class="btn btn-danger float-right delete-daily-button">Delete {{ ucfirst(__('dailies.daily')) }}</a>
        @endif
    </h1>

    {!! Form::open(['url' => $daily->id ? 'admin/data/dailies/edit/' . $daily->id : 'admin/data/dailies/create', 'files' => true]) !!}

    <h3>Basic Information</h3>
    <div class="row">
        <div class="form-group col-md">
            {!! Form::label('name', 'Name') !!}
            {!! Form::text('name', $daily->name, ['class' => 'form-control']) !!}
        </div>
        @if (!$daily->id)
            <div class="form-group col-md">
                {!! Form::label('type', 'Type') !!} {!! add_help('Button: one click to collect a reward. Wheel: spin a wheel for one of its prizes. This can\'t be changed later.') !!}
                {!! Form::select('type', ['Button' => 'Button', 'Wheel' => 'Wheel'], $daily->type ?? 'Button', ['class' => 'form-control']) !!}
            </div>
        @else
            <div class="form-group col-md">
                {!! Form::label('Type') !!}
                <div class="form-control-plaintext">{{ $daily->type }}</div>
            </div>
        @endif
    </div>

    <div class="form-group">
        {!! Form::label('description', 'Description (Optional)') !!}
        {!! Form::textarea('description', $daily->description, ['class' => 'form-control wysiwyg']) !!}
    </div>

    <div class="row">
        <div class="form-group col-md">
            {!! Form::label('fee', 'Fee (Optional)') !!} {!! add_help('Charge members this much each time they collect. Leave at 0 for free.') !!}
            {!! Form::number('fee', $daily->fee ?? 0, ['class' => 'form-control', 'min' => 0]) !!}
        </div>
        <div class="form-group col-md">
            {!! Form::label('currency_id', 'Fee Currency (Optional)') !!} {!! add_help('The currency the fee is paid in. With none chosen there is no fee.') !!}
            {!! Form::select('currency_id', $currencies, $daily->currency_id, ['class' => 'form-control', 'placeholder' => 'No fee']) !!}
        </div>
    </div>

    @if ($daily->id)
        @if ($daily->type == 'Wheel')
            @include('admin.dailies._create_edit_wheel_daily', ['wheel' => $daily->wheel])
        @else
            @include('admin.dailies._create_edit_button_daily')
        @endif
    @else
        <p class="text-muted">Options, images and rewards can be set once the {{ __('dailies.daily') }} is created. It starts hidden from members.</p>
    @endif

    <div class="text-right">
        {!! Form::submit($daily->id ? 'Edit' : 'Create', ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}

    @if ($daily->id)
        @include('admin.dailies._loot_select_row', ['items' => $items, 'currencies' => $currencies, 'tables' => $tables, 'raffles' => $raffles, 'genoPresets' => $genoPresets])
    @endif
@endsection

@section('scripts')
    @parent
    @if ($daily->id)
        @include('js._loot_js', ['showLootTables' => true, 'showRaffles' => true, 'showGenos' => true])
    @endif
    <script>
        $(document).ready(function() {
            $('#is_timed_daily').change(function() {
                $('.daily-timed-quantity').toggleClass('hide', !$(this).is(':checked'));
            });
            $(".daily-datepicker").datetimepicker({
                dateFormat: "yy-mm-dd",
                timeFormat: 'HH:mm:ss',
            });
            $('.delete-daily-button').on('click', function(e) {
                e.preventDefault();
                loadModal("{{ url('admin/data/dailies/delete') }}/{{ $daily->id }}", 'Delete {{ ucfirst(__('dailies.daily')) }}');
            });
        });
    </script>
@endsection
