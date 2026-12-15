<div class="form-group">
    {!! Form::checkbox('is_timed_daily', 1, $daily->is_timed_daily ?? 0, ['class' => 'form-check-input ml-0', 'id' => 'is_timed_daily']) !!}
    {!! Form::label('is_timed_daily', 'Timed ' . __('dailies.daily'), ['class' => 'form-check-label ml-3']) !!} {!! add_help('Opens and closes the ' . __('dailies.daily') . ' by itself between these times (checked every minute; times are UTC).') !!}
</div>
<div class="daily-timed-quantity {{ $daily->is_timed_daily ? '' : 'hide' }}">
    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('start_at', 'Start Time') !!}
            {!! Form::text('start_at', $daily->start_at, ['class' => 'form-control daily-datepicker']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('end_at', 'End Time (Optional)') !!}
            {!! Form::text('end_at', $daily->end_at, ['class' => 'form-control daily-datepicker']) !!}
        </div>
    </div>
</div>
