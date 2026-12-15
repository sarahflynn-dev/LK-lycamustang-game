{!! Form::open(['url' => $isGeno ? 'admin/geno/' . $mustang->id . '/stats' : 'admin/mustang/' . $mustang->slug . '/stats']) !!}
@if ($isGeno)
    <div class="form-group">
        {!! Form::label('Name') !!}
        {!! Form::text('name', $mustang->name, ['class' => 'form-control']) !!}
    </div>
@else
    @include('mustang.admin._name_fields', ['withHeight' => false])
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('Mustang Category') !!}
                {!! Form::select('mustang_category_id', $categories, $mustang->category->id, ['class' => 'form-control']) !!}
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                {!! Form::label('Number') !!} {!! add_help('This number helps to identify the mustang and should preferably be unique either within the category, or among all mustangs.') !!}
                {!! Form::text('number', $number, ['class' => 'form-control mr-2', 'id' => 'number']) !!}
            </div>
        </div>
    </div>
    <div class="form-group">
        {!! Form::label('Mustang Code') !!} {!! add_help('This code identifies the mustang itself. This must be unique among all mustangs (as it\'s used to generate the mustang\'s page URL).') !!}
        {!! Form::text('slug', $mustang->slug, ['class' => 'form-control', 'id' => 'code']) !!}
    </div>
@endif

@include('mustang.admin._horse_details')

<div class="alert alert-info">
    These are displayed on the mustang's profile, but don't have any effect on site functionality except for the following:
    <ul>
        <li>If all switches are off, the mustang cannot be transferred by the user (directly or through trades).</li>
        <li>If a transfer cooldown is set, the mustang also cannot be transferred by the user (directly or through trades) until the cooldown is up.</li>
    </ul>
</div>
<div class="form-group">
    {!! Form::checkbox('is_giftable', 1, $mustang->is_giftable, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
    {!! Form::label('is_giftable', 'Is Giftable', ['class' => 'form-check-label ml-3']) !!}
</div>
<div class="form-group">
    {!! Form::checkbox('is_tradeable', 1, $mustang->is_tradeable, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
    {!! Form::label('is_tradeable', 'Is Tradeable', ['class' => 'form-check-label ml-3']) !!}
</div>
<div class="form-group">
    {!! Form::checkbox('is_sellable', 1, $mustang->is_sellable, ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'resellable']) !!}
    {!! Form::label('is_sellable', 'Is Resellable', ['class' => 'form-check-label ml-3']) !!}
</div>
<div class="form-group">
    {!! Form::label('Resale Value') !!} {!! add_help('This value is publicly displayed on the mustang\'s page. It\'s hidden if zero or lower.') !!}
    {!! Form::text('sale_value', $mustang->sale_value, ['class' => 'form-control']) !!}
</div>
<div class="form-group">
    {!! Form::label('On Transfer Cooldown Until (Optional)') !!}
    <div class="input-group">
        {!! Form::text('transferrable_at', $mustang->transferrable_at, ['class' => 'form-control datepickeralt']) !!}
        <div class="input-group-append">
            <a class="btn btn-info collapsed" href="#collapsedt" data-toggle="collapse"><i class="fas fa-calendar-alt"></i></a>
        </div>
    </div>
    <div class="collapse datepicker" id="collapsedt"></div>
</div>

<div class="text-right">
    {!! Form::submit('Edit', ['class' => 'btn btn-primary']) !!}
</div>
{!! Form::close() !!}

@include('widgets._datetimepicker_js', ['dtinline' => 'datepickeralt', 'dtvalue' => $mustang->transferrable_at])
@include('widgets._phenotype_js')
