{{-- A Geno's name, with a button that names it after its ID. $mustang is null when creating: then the button shows the next ID, and saving uses the one it really gets --}}
@php
    $autoName = $mustang ? $mustang->autoName : 'Geno ' . (App\Models\Mustang\Mustang::withTrashed()->max('id') + 1);
@endphp
<div class="form-group">
    {!! Form::label('geno-name', 'Name') !!} @if (!$mustang)
        {!! add_help('Enter a descriptive name for the type of mustang this Geno can create, e.g. Rare Geno. This will be listed on the Geno masterlist.') !!}
    @endif
    <div class="d-flex">
        {!! Form::text('name', $mustang?->name, ['class' => 'form-control mr-2', 'id' => 'geno-name']) !!}
        <button type="button" class="btn btn-primary text-nowrap" id="geno-auto-name" data-name="{{ $autoName }}">Name from ID</button>
    </div>
    @if (!$mustang)
        {!! Form::hidden('name_from_id', null, ['id' => 'geno-name-from-id']) !!}
    @endif
</div>
<script>
    (function() {
        var name = document.getElementById('geno-name');
        var button = document.getElementById('geno-auto-name');
        var fromId = document.getElementById('geno-name-from-id');
        button.addEventListener('click', function() {
            name.value = button.dataset.name;
            if (fromId) fromId.value = 1;
        });
        // A name that's typed in is kept as it is
        name.addEventListener('input', function() {
            if (fromId) fromId.value = '';
        });
    })();
</script>
