{!! Form::open(['url' => 'admin/mustang/image/' . $image->id . '/traits']) !!}
@if (!$image->mustang->is_geno)
    <div class="form-group">
        {!! Form::label('name', 'Name') !!} {!! add_help('What the mustang is called day to day. This doesn\'t change its Registered Title.') !!}
        {!! Form::text('name', $image->mustang->name, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
    </div>
@endif

<div class="form-group">
    {!! Form::label('Species') !!}
    {!! Form::select('species_id', $specieses, $image->species_id, ['class' => 'form-control', 'id' => 'species']) !!}
</div>

<div class="form-group" id="subtypes">
    {!! Form::label('Subtype (Optional)') !!}
    {!! Form::select('subtype_id', $subtypes, $image->subtype_id, ['class' => 'form-control', 'id' => 'subtype']) !!}
</div>

@if (!$image->mustang->is_geno)
    <div class="form-group">
        {!! Form::label('height', 'Height') !!} {!! add_help('In hands. The number after the dot is inches, so 15.3hh is followed by 16.0hh. Only staff can change this.') !!}
        {!! Form::select('height', App\Models\Mustang\Mustang::heights(), $image->mustang->height, ['class' => 'form-control', 'placeholder' => 'Select Height', 'required']) !!}
    </div>
@endif

@if ($image->mustang->canWear)
    <div class="form-group">
        {!! Form::label('background_item_id', 'Background') !!} {!! add_help('The background behind the art, the same one the owner can apply from their inventory. None takes it off and gives it back to them. Other choices are backgrounds the owner has spare.') !!}
        {!! Form::select(
            'background_item_id',
            $backgrounds,
            $image->mustang->background()->with('stack')->first()?->stack?->item_id,
            ['class' => 'form-control', 'placeholder' => 'None'],
        ) !!}
    </div>
@endif

<div class="form-group">
    {!! Form::label('Traits') !!}
    <div><a href="#" class="btn btn-primary mb-2" id="add-feature">Add Trait</a></div>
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

<div class="text-right">
    {!! Form::submit('Edit', ['class' => 'btn btn-primary']) !!}
</div>
{!! Form::close() !!}

<script>
    $(document).ready(function() {
        @if (config('lorekeeper.extensions.organised_traits_dropdown'))
            $('.original.feature-select').selectize({
                render: {
                    item: featureSelectedRender
                }
            });
        @else
            $('.original.feature-select').selectize();
        @endif
        $('#add-feature').on('click', function(e) {
            e.preventDefault();
            addFeatureRow();
        });
        $('.remove-feature').on('click', function(e) {
            e.preventDefault();
            removeFeatureRow($(this));
        })

        function addFeatureRow() {
            var $clone = $('.feature-row').clone();
            $('#featureList').append($clone);
            $clone.removeClass('hide feature-row');
            $clone.addClass('d-flex');
            $clone.find('.remove-feature').on('click', function(e) {
                e.preventDefault();
                removeFeatureRow($(this));
            })

            @if (config('lorekeeper.extensions.organised_traits_dropdown'))
                $clone.find('.feature-select').selectize({
                    render: {
                        item: featureSelectedRender
                    }
                });
            @else
                $clone.find('.feature-select').selectize();
            @endif
        }

        function removeFeatureRow($trigger) {
            $trigger.parent().remove();
        }

        function featureSelectedRender(item, escape) {
            return '<div><span>' + escape(item["text"].trim()) + ' (' + escape(item["optgroup"].trim()) + ')' + '</span></div>';
        }
        refreshSubtype();
    });

    $("#species").change(function() {
        refreshSubtype();
    });

    function refreshSubtype() {
        var species = $('#species').val();
        var id = '<?php echo $image->id; ?>';
        $.ajax({
            type: "GET",
            url: "{{ url('admin/mustang/image/traits/subtype') }}?species=" + species + "&id=" + id,
            dataType: "text"
        }).done(function(res) {
            $("#subtypes").html(res);
        }).fail(function(jqXHR, textStatus, errorThrown) {
            alert("AJAX call failed: " + textStatus + ", " + errorThrown);
        });

    };
</script>
