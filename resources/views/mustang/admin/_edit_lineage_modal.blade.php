{!! Form::open(['url' => 'admin/lineage/' . $mustang->id]) !!}
@include('mustang.admin._lineage_fields', ['autofill' => false])
@if (!$mustang->is_geno)
    <div class="form-group">
        {!! Form::checkbox('lineage_update_descendants', 1, false, ['class' => 'form-check-input', 'data-toggle' => 'toggle', 'id' => 'lineage_update_descendants']) !!}
        {!! Form::label('lineage_update_descendants', 'Update Descendants', ['class' => 'form-check-label ml-3']) !!} {!! add_help('Copies these ancestors into the lineages of this mustang\'s children and grandchildren, replacing what is there.') !!}
    </div>
@endif
<div class="text-right">
    {!! Form::submit('Edit', ['class' => 'btn btn-primary']) !!}
</div>
{!! Form::close() !!}
<script>
    $('#modal .lineage-select').selectize();
    $('#modal [data-toggle=toggle]').bootstrapToggle();
    $('#modal [data-toggle=tooltip]').tooltip({
        html: true
    });
</script>
