<hr>
<h3>Options</h3>

<div class="row">
    <div class="form-group col-md-6">
        {!! Form::label('daily_timeframe', 'How Often') !!} {!! add_help('How often members can spin. New periods start at midnight UTC; weeks start on Sunday.') !!}
        {!! Form::select('daily_timeframe', App\Models\Daily\Daily::TIMEFRAMES, $daily->daily_timeframe, ['class' => 'form-control']) !!}
    </div>
    <div class="form-group col-md-6">
        {!! Form::label('progress_display', 'Prize Display') !!} {!! add_help('Whether the page lists each segment\'s prizes.') !!}
        {!! Form::select('progress_display', ['none' => 'None', 'all' => 'All prizes shown'], $daily->progress_display == 'hidden' ? 'none' : $daily->progress_display, ['class' => 'form-control']) !!}
    </div>
</div>
<div class="form-group">
    {!! Form::checkbox('is_active', 1, $daily->is_active, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
    {!! Form::label('is_active', 'Active', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Off: hidden from members. Staff can still see it.') !!}
</div>

@include('admin.dailies._timing')

<hr>
<h3>Images</h3>
<p>All optional. If you use an image for the wheel itself, its segments must line up with the segment count below, or prizes won't match what the wheel shows.</p>
<div class="row">
    @foreach ([
        'image' => [ucfirst(__('dailies.daily')) . ' Image', $daily->dailyImageUrl, 'remove_image', 'Shown on the ' . __('dailies.dailies') . ' index. PNG.'],
        'wheel_image' => ['Wheel Image', $wheel?->wheelUrl, 'remove_wheel', 'PNG, the size of the wheel.'],
        'stopper_image' => ['Pointer Image', $wheel?->stopper_extension ? $wheel->stopperUrl : null, 'remove_stopper', 'PNG, about 50×50px. Sits above the wheel.'],
        'background_image' => ['Background Image', $wheel?->backgroundUrl, 'remove_background', 'PNG or JPG, behind the wheel.'],
    ] as $field => [$label, $url, $remove, $hint])
        <div class="form-group col-md-6">
            @if ($url)
                <img src="{{ $url }}" class="mw-100 float-left mr-3" style="max-height: 100px; max-width: 100px;" alt="">
            @endif
            {!! Form::label($field, $label) !!}
            <div>{!! Form::file($field, ['data-crop']) !!}</div>
            <div class="text-muted small">{{ $hint }}</div>
            @if ($url)
                <div class="form-check">
                    {!! Form::checkbox($remove, 1, false, ['class' => 'form-check-input', 'id' => $remove]) !!}
                    {!! Form::label($remove, 'Remove current image', ['class' => 'form-check-label']) !!}
                </div>
            @endif
        </div>
    @endforeach
</div>

<hr>
<h3>Wheel</h3>
<div class="row">
    <div class="form-group col-lg col-6">
        {!! Form::label('size', 'Size (px)') !!}
        {!! Form::number('size', $wheel->size ?? 400, ['class' => 'form-control', 'min' => 100, 'max' => 1000]) !!}
    </div>
    <div class="form-group col-lg col-6">
        {!! Form::label('alignment', 'Alignment') !!}
        {!! Form::select('alignment', ['center' => 'Center', 'left' => 'Left', 'right' => 'Right'], $wheel->alignment ?? 'center', ['class' => 'form-control']) !!}
    </div>
    <div class="form-group col-lg col-6">
        {!! Form::label('segment_number', 'Segments') !!} {!! add_help('How many slices the wheel has (1–36). Save to update the colour list below.') !!}
        {!! Form::number('segment_number', $wheel->segment_number ?? 4, ['class' => 'form-control', 'min' => 1, 'max' => 36]) !!}
    </div>
    <div class="form-group col-lg col-6">
        {!! Form::label('text_orientation', 'Text') !!}
        {!! Form::select('text_orientation', ['curved' => 'Curved', 'vertical' => 'Vertical', 'horizontal' => 'Horizontal'], $wheel->text_orientation ?? 'curved', ['class' => 'form-control']) !!}
    </div>
    <div class="form-group col-lg col-6">
        {!! Form::label('text_fontsize', 'Font Size') !!}
        {!! Form::number('text_fontsize', $wheel->text_fontsize ?? 18, ['class' => 'form-control', 'min' => 6, 'max' => 72]) !!}
    </div>
</div>

<h5>Segment Colours &amp; Text</h5>
<p class="text-muted small">Segment 1 starts just right of the top. Blank colours use the site palette. Text is drawn over a wheel image too.</p>
<table class="table table-sm">
    <thead>
        <tr>
            <th style="width: 6em;">Segment</th>
            <th>Text</th>
            <th>Colour</th>
        </tr>
    </thead>
    <tbody>
        @php $segments = $wheel?->segmentStyles ?? []; @endphp
        @for ($i = 0; $i < ($wheel->segment_number ?? 4); $i++)
            <tr>
                <td class="align-middle">{{ $i + 1 }}</td>
                <td>{!! Form::text('segment_style[text][]', $segments[$i]['text'] ?? '', ['class' => 'form-control', 'maxlength' => 40]) !!}</td>
                <td>
                    <div class="input-group cp">
                        {!! Form::text('segment_style[color][]', $segments[$i]['fillStyle'] ?? null, ['class' => 'form-control']) !!}
                        <span class="input-group-append">
                            <span class="input-group-text colorpicker-input-addon"><i></i></span>
                        </span>
                    </div>
                </td>
            </tr>
        @endfor
    </tbody>
</table>

<hr>
<h3>Prizes</h3>
<p>Set the prize for each segment by its number. Every reward with the same segment number is given together. Segment 0 is the fallback for segments with no prize of their own.</p>

@include('admin.dailies._loot_select', ['loots' => $daily->rewards, 'stepLabel' => 'Segment'])
