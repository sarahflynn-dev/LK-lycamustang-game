<p>This will accept the approval request, creating an update for the mustang and consuming the items and/or currency attached to this request. You can correct the Geno's details below. If the
    picture needs changes, please cancel the request and ask the user to make them.</p>
{!! Form::open(['url' => 'admin/designs/edit/' . $request->id . '/approve']) !!}
<h3>Basic Information</h3>
@include('mustang.admin._name_fields', ['mustang' => $request->mustang, 'height' => $request->mustang->height ?? $request->height, 'heightOptional' => true])
@include('admin.designs._geno_details')

<h3>Masterlist Information</h3>
<div class="form-group">
    {!! Form::label('Mustang Category') !!}
    <select name="mustang_category_id" id="category" class="form-control" placeholder="Select Category">
        <option value="" data-code="">Select Category</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" data-code="{{ $category->code }}" {{ $request->mustang->mustang_category_id == $category->id ? 'selected' : '' }}>{{ $category->name }} ({{ $category->code }})</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    {!! Form::label('Number') !!} {!! add_help('This number helps to identify the mustang and should preferably be unique either within the category, or among all mustangs.') !!}
    <div class="d-flex">
        {!! Form::text('number', $request->mustang->number, ['class' => 'form-control mr-2', 'id' => 'number']) !!}
        <a href="#" id="pull-number" class="btn btn-primary" data-toggle="tooltip"
            title="This will find the highest number assigned to a mustang currently and add 1 to it. It can be adjusted to pull the highest number in the category or the highest overall number - this setting is in the code.">Pull Next Number</a>
    </div>
</div>

<div class="form-group">
    {!! Form::label('Mustang Code') !!} {!! add_help('This code identifies the mustang itself. You don\'t have to use the automatically generated code, but this must be unique among all mustangs (as it\'s used to generate the mustang\'s page URL).') !!}
    {!! Form::text('slug', $request->mustang->slug, ['class' => 'form-control', 'id' => 'code']) !!}
</div>

<div class="form-group">
    {!! Form::label('Description (Optional)') !!} {!! add_help('This section is for making additional notes about the mustang and is separate from the mustang\'s profile (this is not editable by the user).') !!}
    {!! Form::textarea('description', $request->mustang->description, ['class' => 'form-control wysiwyg']) !!}
</div>


<h3>Transfer Information</h3>

<div class="alert alert-info">
    These are displayed on the mustang's profile, but don't have any effect on site functionality except for the following:
    <ul>
        <li>If all switches are off, the mustang cannot be transferred by the user (directly or through trades).</li>
        <li>If a transfer cooldown is set, the mustang also cannot be transferred by the user (directly or through trades) until the cooldown is up.</li>
    </ul>
</div>
<div class="form-group">
    {!! Form::checkbox('is_giftable', 1, $request->mustang->is_giftable, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
    {!! Form::label('is_giftable', 'Is Giftable', ['class' => 'form-check-label ml-3']) !!}
</div>
<div class="form-group">
    {!! Form::checkbox('is_tradeable', 1, $request->mustang->is_tradeable, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
    {!! Form::label('is_tradeable', 'Is Tradeable', ['class' => 'form-check-label ml-3']) !!}
</div>
<div class="form-group">
    {!! Form::checkbox('is_sellable', 1, $request->mustang->is_sellable, ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'resellable']) !!}
    {!! Form::label('is_sellable', 'Is Resellable', ['class' => 'form-check-label ml-3']) !!}
</div>
<div class="card mb-3" id="resellOptions">
    <div class="card-body">
        {!! Form::label('Resale Value') !!} {!! add_help('This value is publicly displayed on the mustang\'s page.') !!}
        {!! Form::text('sale_value', $request->mustang->sale_value, ['class' => 'form-control']) !!}
    </div>
</div>
<div class="form-group">
    {!! Form::label('On Transfer Cooldown Until (Optional)') !!}
    {!! Form::text('transferrable_at', $request->mustang->transferrable_at, ['class' => 'form-control datepicker']) !!}
</div>

<h3>Image Settings</h3>

<div class="form-group">
    {!! Form::checkbox('set_active', 1, true, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
    {!! Form::label('set_active', 'Set Active Image', ['class' => 'form-check-label ml-3']) !!} {!! add_help('This will set the new approved image as the mustang\'s masterlist image.') !!}
</div>
<div class="form-group">
    {!! Form::checkbox('invalidate_old', 1, true, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
    {!! Form::label('invalidate_old', 'Invalidate Old Image', ['class' => 'form-check-label ml-3']) !!} {!! add_help('This will mark the last image attached to the mustang as an invalid reference.') !!}
</div>
@if (config('lorekeeper.extensions.remove_geno_image') && $request->mustang->is_geno)
    <div class="form-group">
        {!! Form::label('Remove Geno Image') !!} {!! add_help('This will either hide or delete the Geno placeholder image if set.') !!}
        {!! Form::select('remove_geno_image', [0 => 'Leave Geno Image', 1 => 'Hide Geno Image', 2 => 'Delete Geno Image'], null, ['class' => 'form-control']) !!}
    </div>
@endif

<div class="d-flex flex-wrap align-items-center justify-content-end">
    <div class="custom-control custom-checkbox mr-3">
        {!! Form::checkbox('notify_changes', 1, false, ['class' => 'custom-control-input', 'id' => 'notifyChanges']) !!}
        {!! Form::label('notifyChanges', 'Notify User', ['class' => 'custom-control-label']) !!} {!! add_help('Tells the user what you changed. If this is off, or you changed nothing, they only hear that the request was approved.') !!}
    </div>
    {!! Form::submit('Approve Request', ['class' => 'btn btn-success']) !!}
</div>
{!! Form::close() !!}

@include('widgets._mustang_create_options_js')
@include('widgets._mustang_code_js')
@include('widgets._datetimepicker_js')
