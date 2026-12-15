<p>For each ancestor, pick a mustang from the site or type a name. If you do both, the mustang is used. Leave unknown ancestors empty.</p>
<div class="form-group">
    {!! Form::checkbox('lineage_autofill', 1, $autofill, ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'lineage_autofill']) !!}
    {!! Form::label('lineage_autofill', 'Fill In Older Ancestors', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Copies older ancestors from the lineages of the mustangs picked here. Where those lineages have an ancestor, it replaces what is entered below.') !!}
</div>
@foreach ([1, 2, 3] as $generation)
    @if ($generation == 3)
        <div class="mb-3"><a href="#olderAncestors" data-toggle="collapse" class="dropdown-toggle" aria-expanded="false" aria-controls="olderAncestors">Great-Grandparents</a></div>
        <div class="collapse" id="olderAncestors">
    @endif
    <div class="row">
        @foreach (\App\Models\Mustang\MustangLineage::generation($generation) as $key)
            @php
                $label = \App\Models\Mustang\MustangLineage::ANCESTORS[$key];
                $id = $lineage[$key . '_id'] ?? null;
                $linked = $id && isset($options[$id]);
            @endphp
            <div class="col-md-6 form-group">
                {!! Form::label('lineage_' . $key . '_id', $label) !!}
                {!! Form::select('lineage[' . $key . '][id]', $options, $linked ? $id : null, ['class' => 'form-control lineage-select mb-1', 'id' => 'lineage_' . $key . '_id', 'placeholder' => 'Pick a Mustang']) !!}
                {!! Form::text('lineage[' . $key . '][name]', $linked ? null : $lineage[$key . '_name'] ?? null, ['class' => 'form-control', 'maxlength' => 191, 'placeholder' => 'Or type a name', 'aria-label' => $label . ' name']) !!}
            </div>
        @endforeach
    </div>
    @if ($generation == 3)
        </div>
    @endif
@endforeach
