@php
    $saved = $tag->getData();
    $anomalyChoices = ['*' => 'Any abnormality'] + $anomalies;
@endphp
<p>Players use this item on their Genos in the Geno Studio, without staff approval. It uses up the item and one of the Geno's edits.</p>
<p>For example, a Winterberry that gives two copies of Lp would use "Give two copies, if it has one" with "Lp". To refuse a Geno that already has both, pick "Has two copies of" with "Lp" below, and write the message.</p>
<p>If a Geno has two parents, the item is always refused when they couldn't have a foal with those genes. You don't need to set that up. Abnormalities aren't checked.</p>

<h3 class="h5">What It Does</h3>
<p class="small">Changes happen in order. A change that can't be made is skipped, such as adding a copy when there's no room. A re-roll has to be the only change.</p>
<div id="studioSteps">
    @for ($i = 0; $i < $maxSteps; $i++)
        @php $step = $saved['steps'][$i] ?? []; @endphp
        <div class="form-row studio-row" data-kind="effect">
            <div class="col-md-5 form-group">
                {!! Form::select('steps[' . $i . '][effect]', $effects, $step['effect'] ?? null, ['class' => 'form-control studio-type', 'placeholder' => 'Nothing', 'aria-label' => 'Change ' . ($i + 1)]) !!}
            </div>
            <div class="col-md form-group studio-gene">
                {!! Form::select('steps[' . $i . '][gene]', $genes, $step['target'] ?? null, ['class' => 'form-control', 'placeholder' => 'Pick an allele', 'aria-label' => 'Allele']) !!}
            </div>
            <div class="col-md form-group studio-to">
                {!! Form::select('steps[' . $i . '][to]', $genes, $step['to'] ?? null, ['class' => 'form-control', 'placeholder' => 'Into', 'aria-label' => 'Into']) !!}
            </div>
            <div class="col-md form-group studio-anomaly">
                {!! Form::select('steps[' . $i . '][anomaly]', $anomalyChoices, $step['target'] ?? null, ['class' => 'form-control', 'placeholder' => 'Pick an abnormality', 'aria-label' => 'Abnormality']) !!}
            </div>
        </div>
    @endfor
</div>
<p class="small">For "Add an abnormality", "Any abnormality" adds a random one. For "Remove an abnormality", it removes them all.</p>

<h3 class="h5 mt-3">When It Refuses</h3>
<p class="small">The first reason that fits a Geno shows its message, and the item isn't used up.</p>
<div id="studioRules">
    @for ($i = 0; $i < $maxRules; $i++)
        @php $rule = $saved['rules'][$i] ?? []; @endphp
        <div class="studio-row {{ $i > 0 ? 'border-top pt-3' : '' }}" data-kind="condition">
            <div class="form-row">
                <div class="col-md-6 form-group">
                    {!! Form::select('rules[' . $i . '][condition]', $conditions, $rule['condition'] ?? null, ['class' => 'form-control studio-type', 'placeholder' => 'No reason', 'aria-label' => 'Reason ' . ($i + 1)]) !!}
                </div>
                <div class="col-md-6 form-group studio-gene">
                    {!! Form::select('rules[' . $i . '][gene]', $genes, $rule['target'] ?? null, ['class' => 'form-control', 'placeholder' => 'Pick an allele', 'aria-label' => 'Allele']) !!}
                </div>
                <div class="col-md-6 form-group studio-anomaly">
                    {!! Form::select('rules[' . $i . '][anomaly]', $anomalyChoices, $rule['target'] ?? null, ['class' => 'form-control', 'placeholder' => 'Pick an abnormality', 'aria-label' => 'Abnormality']) !!}
                </div>
            </div>
            <div class="form-group studio-message">
                {!! Form::text('rules[' . $i . '][message]', $rule['message'] ?? null, ['class' => 'form-control', 'maxlength' => 300, 'placeholder' => 'Message, such as: This Geno already has two copies of Lp.', 'aria-label' => 'Message']) !!}
            </div>
        </div>
    @endfor
</div>

<div class="form-group mt-3">
    {!! Form::label('message', 'Message When Nothing Would Change (Optional)') !!}
    {!! Form::text('message', $saved['message'], ['class' => 'form-control', 'maxlength' => 300, 'placeholder' => $tag->item->name . ' wouldn\'t change anything on this Geno.']) !!}
</div>

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            var targets = @json($targets);

            // Shows only the fields each row needs, and one empty row at the end of each list
            function refresh() {
                $('#studioSteps, #studioRules').each(function() {
                    var emptyShown = false;
                    $(this).find('.studio-row').each(function() {
                        var type = $(this).find('.studio-type').val();
                        var target = type ? targets[$(this).data('kind')][type] : null;
                        toggle($(this).find('.studio-gene'), target === 'gene');
                        toggle($(this).find('.studio-anomaly'), target === 'anomaly');
                        toggle($(this).find('.studio-to'), type === 'swap');
                        toggle($(this).find('.studio-message'), Boolean(type));
                        $(this).toggleClass('d-none', !type && emptyShown);
                        if (!type) emptyShown = true;
                    });
                });
            }

            function toggle($field, isShown) {
                $field.toggleClass('d-none', !isShown).find('select, input').prop('disabled', !isShown).prop('required', isShown);
            }
            $(document).on('change', '.studio-type', refresh);
            refresh();
        });
    </script>
@endsection
