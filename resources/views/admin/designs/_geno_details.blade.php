{{-- The Geno's own details, which staff can correct as they approve it --}}
@php $geno = $request->mustang; @endphp
<h3>Geno Details</h3>
<p>Correct anything you need to. Changes are saved when you approve the request.</p>
{!! Form::hidden('edit_geno', 1) !!}
@include('mustang.admin._horse_details', ['mustang' => $geno])
<div class="form-group">
    {!! Form::label('subtype_id', 'Build') !!}
    {!! Form::select('subtype_id', $subtypes, $geno->image->subtype_id ?: $request->subtype_id, ['class' => 'form-control', 'placeholder' => 'None']) !!}
</div>
<div class="form-group">
    {!! Form::label('Traits') !!}
    <div><a href="#" class="btn btn-primary mb-2" id="add-feature">Add Trait</a></div>
    <div id="featureList">
        @foreach ($traits as $trait)
            <div class="d-flex mb-2">
                {!! Form::select('feature_id[]', $features, $trait->feature_id, ['class' => 'form-control mr-2 feature-select original', 'placeholder' => 'Select Trait']) !!}
                {!! Form::text('feature_data[]', $trait->data, ['class' => 'form-control mr-2', 'placeholder' => 'Extra Info (Optional)']) !!}
                <a href="#" class="remove-feature btn btn-danger mb-2" aria-label="Remove trait">×</a>
            </div>
        @endforeach
    </div>
    <div class="feature-row hide mb-2">
        {!! Form::select('feature_id[]', $features, null, ['class' => 'form-control mr-2 feature-select', 'placeholder' => 'Select Trait']) !!}
        {!! Form::text('feature_data[]', null, ['class' => 'form-control mr-2', 'placeholder' => 'Extra Info (Optional)']) !!}
        <a href="#" class="remove-feature btn btn-danger mb-2" aria-label="Remove trait">×</a>
    </div>
</div>

@include('widgets._phenotype_js')
<script>
    $(document).ready(function() {
        var $list = $('#featureList');

        function pick($select) {
            $select.selectize({
                render: {
                    item: function(item, escape) {
                        return '<div><span>' + escape(item.text.trim()) + (item.optgroup ? ' (' + escape(item.optgroup.trim()) + ')' : '') + '</span></div>';
                    }
                }
            });
        }

        pick($list.find('.feature-select'));
        $('#add-feature').on('click', function(e) {
            e.preventDefault();
            var $row = $('.feature-row').clone().removeClass('hide feature-row').addClass('d-flex').appendTo($list);
            pick($row.find('.feature-select'));
        });
        $list.on('click', '.remove-feature', function(e) {
            e.preventDefault();
            $(this).parent().remove();
        });
    });
</script>
