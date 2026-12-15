@php
    $level = \App\Models\Mustang\MustangLineageRestriction::levelOf($type, $id);
@endphp
<div class="form-group">
    {!! Form::label('lineage_restriction', 'Lineage') !!} {!! add_help('If a mustang\'s category, species, subtype and rarity are set differently, the strictest one applies.') !!}
    {!! Form::select(
        'lineage_restriction',
        [
            0 => 'Can have ancestors and descendants',
            1 => 'Can have ancestors, but no descendants',
            2 => 'No lineage at all',
        ],
        $level,
        ['class' => 'form-control', 'id' => 'lineage_restriction'],
    ) !!}
</div>
