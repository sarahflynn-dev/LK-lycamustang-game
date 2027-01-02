@extends('admin.layout')

@section('admin-title')
    Edit {{ $isGeno ? 'Geno' : 'Mustang' }}
@endsection

@section('admin-content')
    {!! breadcrumbs(['Admin Panel' => 'admin', $mustang->fullName => $mustang->url, 'Edit' => $isGeno ? 'admin/geno/' . $mustang->id . '/edit' : 'admin/mustang/' . $mustang->slug . '/edit']) !!}

    <h1>Edit {{ $isGeno ? 'Geno' : 'Mustang' }}: {!! $mustang->displayName !!}</h1>
    <p>Everything about this {{ $isGeno ? 'Geno' : 'mustang' }} on one page. Each change is logged as it would be from its page. If anything can't be saved, nothing is.</p>

    {!! Form::open(['url' => $isGeno ? 'admin/geno/' . $mustang->id . '/edit' : 'admin/mustang/' . $mustang->slug . '/edit']) !!}

    <h3>Basic Information</h3>
    @if ($isGeno)
        @include('mustang.admin._geno_name_field')
    @else
        @include('mustang.admin._name_fields', ['mustang' => $mustang, 'withHeight' => true])
        <div class="row">
            <div class="col-md-6 form-group">
                {!! Form::label('Mustang Category') !!}
                {!! Form::select('mustang_category_id', $categories, $mustang->mustang_category_id, ['class' => 'form-control']) !!}
            </div>
            <div class="col-md-6 form-group">
                {!! Form::label('Number') !!} {!! add_help('This number helps to identify the mustang and should preferably be unique either within the category, or among all mustangs.') !!}
                {!! Form::text('number', $number, ['class' => 'form-control', 'id' => 'number']) !!}
            </div>
        </div>
        <div class="form-group">
            {!! Form::label('Mustang Code') !!} {!! add_help('Must be unique among all mustangs, as it\'s used for the mustang\'s page URL.') !!}
            {!! Form::text('slug', $mustang->slug, ['class' => 'form-control', 'id' => 'code']) !!}
        </div>
    @endif

    <div class="form-group">
        {!! Form::label('Description (Optional)') !!}
        {!! Form::textarea('description', $mustang->description, ['class' => 'form-control wysiwyg']) !!}
    </div>

    <div class="form-group">
        {!! Form::checkbox('is_visible', 1, $mustang->is_visible, ['class' => 'form-check-input', 'data-toggle' => 'toggle']) !!}
        {!! Form::label('is_visible', 'Is Visible', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Turn this off to hide the ' . ($isGeno ? 'Geno' : 'mustang') . ' from everyone without the Manage Masterlist power, including its owner.') !!}
    </div>

    <h3>Owner</h3>
    <p>
        Owned by {!! $mustang->user ? $mustang->user->displayName : ($mustang->owner_url ? prettyProfileLink($mustang->owner_url) : 'nobody') !!}.
        To give it to someone else, pick a user or enter an off-site profile URL. Leave both empty to keep the owner. Both owners are notified, as with a transfer from the {{ $isGeno ? 'Geno' : 'mustang' }}'s page.
    </p>
    <div class="row">
        <div class="col-md-6 form-group">
            {!! Form::label('recipient_id', 'New Owner (Optional)') !!}
            {!! Form::select('recipient_id', $userOptions, null, ['class' => 'form-control', 'placeholder' => 'Keep the current owner', 'id' => 'userSelect']) !!}
        </div>
        <div class="col-md-6 form-group">
            {!! Form::label('recipient_url', 'New Owner URL (Optional)') !!}
            {!! Form::text('recipient_url', null, ['class' => 'form-control']) !!}
        </div>
    </div>
    <div class="form-group">
        {!! Form::label('reason', 'Reason for the Transfer (Optional)') !!}
        {!! Form::text('reason', null, ['class' => 'form-control', 'maxlength' => 200]) !!}
    </div>

    <h3>Horse Details</h3>
    @include('mustang.admin._horse_details', ['mustang' => $mustang])

    <h3>Lineage</h3>
    @include('mustang.admin._lineage_fields', ['lineage' => $lineage, 'options' => $ancestors, 'autofill' => false])
    @if (!$isGeno)
        <div class="form-group">
            {!! Form::checkbox('lineage_update_descendants', 1, false, ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'lineage_update_descendants']) !!}
            {!! Form::label('lineage_update_descendants', 'Update Descendants', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Copies these ancestors into the lineages of this mustang\'s children and grandchildren, replacing what is there.') !!}
        </div>
    @endif

    <h3>Transfer Information</h3>
    <div class="alert alert-info">
        If all switches are off, the owner can't transfer the {{ $isGeno ? 'Geno' : 'mustang' }} (directly or through trades). Neither can they while a transfer cooldown is set.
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
    <div class="card mb-3" id="resellOptions">
        <div class="card-body">
            {!! Form::label('Resale Value') !!} {!! add_help('This value is publicly displayed on the ' . ($isGeno ? 'Geno' : 'mustang') . '\'s page.') !!}
            {!! Form::text('sale_value', $mustang->sale_value, ['class' => 'form-control']) !!}
        </div>
    </div>
    <div class="form-group">
        {!! Form::label('On Transfer Cooldown Until (Optional)') !!}
        {!! Form::text('transferrable_at', $mustang->transferrable_at, ['class' => 'form-control datepicker']) !!}
    </div>

    {{-- Genos have no art until their design is approved --}}
    @if (!$isGeno)
        <h3>Image</h3>
        @if ($image)
            <div class="d-flex align-items-center mb-3">
                <a href="{{ $image->imageUrl }}" data-lightbox="entry" class="mr-3"><img src="{{ $image->thumbnailUrl }}" alt="Current image" class="img-thumbnail" style="max-width: 150px;" /></a>
                <div>
                    To replace the art, add another image, or change credits and notes, use the <a href="{{ $mustang->url }}/images">Images page</a>.
                </div>
            </div>
        @endif
    @endif

    <h3>Traits</h3>
    @if (!$image)
        <p>This {{ $isGeno ? 'Geno' : 'mustang' }} has no image, so it has no traits to edit.</p>
    @else
        <div class="form-group">
            {!! Form::label('Species') !!}
            {!! Form::select('species_id', $specieses, $image->species_id, ['class' => 'form-control', 'id' => 'species']) !!}
        </div>
        <div class="form-group" id="subtypes">
            {!! Form::label('Subtype (Optional)') !!}
            {!! Form::select('subtype_id', $subtypes, $image->subtype_id, ['class' => 'form-control', 'id' => 'subtype']) !!}
        </div>
        @if ($mustang->canWear)
            <div class="form-group">
                {!! Form::label('background_item_id', 'Background') !!} {!! add_help('The background behind the art, the same one the owner can apply from their inventory. None takes it off and gives it back to them. Other choices are backgrounds the owner has spare.') !!}
                {!! Form::select(
                    'background_item_id',
                    $backgrounds,
                    $mustang->background()->with('stack')->first()?->stack?->item_id,
                    ['class' => 'form-control', 'placeholder' => 'None'],
                ) !!}
            </div>
        @endif
        <div class="form-group">
            {!! Form::label('Traits') !!}
            <div>
                <a href="#" class="btn btn-primary mb-2" id="add-feature">Add Trait</a>
                <a href="#" class="btn btn-outline-info mb-2" id="add-genotype-features">Add from Genotype</a>
            </div>
            <div class="small text-muted mb-2" id="genotype-features-message" aria-live="polite"></div>
            <div id="featureList">
                @foreach ($image->features as $feature)
                    <div class="d-flex mb-2">
                        {!! Form::select('feature_id[]', $features, $feature->feature_id, ['class' => 'form-control mr-2 feature-select original', 'placeholder' => 'Select Trait']) !!}
                        {!! Form::text('feature_data[]', $feature->data, ['class' => 'form-control mr-2', 'placeholder' => 'Extra Info (Optional)']) !!}
                        <a href="#" class="remove-feature btn btn-danger mb-2">×</a>
                    </div>
                @endforeach
            </div>
            <div class="feature-row hide mb-2">
                {!! Form::select('feature_id[]', $features, null, ['class' => 'form-control mr-2 feature-select', 'placeholder' => 'Select Trait']) !!}
                {!! Form::text('feature_data[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Extra Info (Optional)']) !!}
                <a href="#" class="remove-feature btn btn-danger mb-2">×</a>
            </div>
        </div>
    @endif

    <div class="text-right">
        {!! Form::submit('Save ' . ($isGeno ? 'Geno' : 'Mustang'), ['class' => 'btn btn-primary']) !!}
    </div>
    {!! Form::close() !!}
@endsection

@section('scripts')
    @parent
    @include('widgets._phenotype_js')
    @include('widgets._genotype_traits_js')
    @include('widgets._mustang_create_options_js')
    @include('widgets._datetimepicker_js')
    <script>
        $(function() {
            $('.lineage-select').selectize();
            $('.original.feature-select').selectize();

            // The hidden template row isn't sent with the form
            $('form').on('submit', function() {
                $('.feature-row').remove();
            });

            $('#add-feature').on('click', function(e) {
                e.preventDefault();
                const $clone = $('.feature-row').clone();
                $('#featureList').append($clone);
                $clone.removeClass('hide feature-row').addClass('d-flex');
                $clone.find('.feature-select').selectize();
            });
            $('#featureList').on('click', '.remove-feature', function(e) {
                e.preventDefault();
                $(this).parent().remove();
            });

            $('#species').on('change', function() {
                $.get("{{ url('admin/mustang/image/traits/subtype') }}", {
                    species: $(this).val(),
                    id: {{ $image?->id ?? 0 }}
                }).done(res => $('#subtypes').html(res));
            });
        });
    </script>
@endsection
