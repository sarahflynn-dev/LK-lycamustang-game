@if ($rarity)
    {!! Form::open(['url' => 'admin/data/rarities/delete/' . $rarity->id]) !!}

    <p>You are about to delete the rarity <strong>{{ $rarity->name }}</strong>. This is not reversible. You can't delete it while a trait, sighting, Geno preset or the import setting uses it.</p>
    <p>Are you sure you want to delete <strong>{{ $rarity->name }}</strong>?</p>

    <div class="text-right">
        {!! Form::submit('Delete Rarity', ['class' => 'btn btn-danger']) !!}
    </div>

    {!! Form::close() !!}
@else
    Invalid rarity selected.
@endif
