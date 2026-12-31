<hr>
<h3>Options</h3>

<div class="row">
    <div class="form-group col-md-6">
        {!! Form::label('daily_timeframe', 'How Often') !!} {!! add_help('How often members can collect. New periods start at midnight UTC; weeks start on Sunday.') !!}
        {!! Form::select('daily_timeframe', App\Models\Daily\Daily::TIMEFRAMES, $daily->daily_timeframe, ['class' => 'form-control']) !!}
    </div>
    <div class="form-group col-md-6">
        {!! Form::label('progress_display', 'Progress Display') !!} {!! add_help('What the page shows of each step\'s rewards.') !!}
        {!! Form::select('progress_display', ['none' => 'None', 'hidden' => 'Rewards hidden until reached', 'all' => 'All rewards shown'], $daily->progress_display, ['class' => 'form-control']) !!}
    </div>
</div>
<div class="row">
    <div class="form-group col-md-4">
        {!! Form::checkbox('is_active', 1, $daily->is_active, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
        {!! Form::label('is_active', 'Active', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Off: hidden from members. Staff can still see it.') !!}
    </div>
    <div class="form-group col-md-4">
        {!! Form::checkbox('is_loop', 1, $daily->is_loop, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
        {!! Form::label('is_loop', 'Loop', ['class' => 'form-check-label ml-3']) !!} {!! add_help('On: after the last step, start again from step 1. Off: members collect each step once, then they\'re done.') !!}
    </div>
    <div class="form-group col-md-4">
        {!! Form::checkbox('is_streak', 1, $daily->is_streak, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
        {!! Form::label('is_streak', 'Streak', ['class' => 'form-check-label ml-3']) !!} {!! add_help('On: a member who misses a period starts over from step 1.') !!}
    </div>
</div>

@include('admin.dailies._timing')

<hr>
<h3>Images</h3>

<div class="row">
    <div class="form-group col-md-6">
        @if ($daily->has_image)
            <img src="{{ $daily->dailyImageUrl }}" class="mw-100 float-left mr-3" style="max-height: 100px;" alt="">
        @endif
        {!! Form::label('image', ucfirst(__('dailies.daily')) . ' Image (Optional)') !!} {!! add_help('Shown on the ' . __('dailies.dailies') . ' index and at the top of this ' . __('dailies.daily') . '\'s page.') !!}
        <div>{!! Form::file('image', ['data-crop']) !!}</div>
        <div class="text-muted small">PNG. Use the same size for all {{ __('dailies.dailies') }}.</div>
        @if ($daily->has_image)
            <div class="form-check">
                {!! Form::checkbox('remove_image', 1, false, ['class' => 'form-check-input', 'id' => 'remove_image']) !!}
                {!! Form::label('remove_image', 'Remove current image', ['class' => 'form-check-label']) !!}
            </div>
        @endif
    </div>
    <div class="form-group col-md-6">
        @if ($daily->has_button_image)
            <img src="{{ $daily->buttonImageUrl }}" class="mw-100 float-left mr-3" style="max-height: 100px;" alt="">
        @endif
        {!! Form::label('button_image', 'Button Image (Optional)') !!} {!! add_help('Used in place of the plain "Collect Reward" button.') !!}
        <div>{!! Form::file('button_image', ['data-crop']) !!}</div>
        <div class="text-muted small">PNG, around 200×200px.</div>
        @if ($daily->has_button_image)
            <div class="form-check">
                {!! Form::checkbox('remove_button_image', 1, false, ['class' => 'form-check-input', 'id' => 'remove_button_image']) !!}
                {!! Form::label('remove_button_image', 'Remove current button image', ['class' => 'form-check-label']) !!}
            </div>
        @endif
    </div>
</div>

<hr>
<h3>Rewards</h3>
<p>What members get when they collect. For an element of chance, give a loot table.</p>
<p><strong>Steps</strong> make a {{ __('dailies.daily') }} progress: the first collection gives the step 1 rewards, the next step 2, and so on. Leave everything at step 1 if you don't need that.
    Rewards at step 0 are a fallback for any step with no rewards of its own (they aren't shown in the progress display).</p>

@include('admin.dailies._loot_select', ['loots' => $daily->rewards, 'stepLabel' => 'Step'])
