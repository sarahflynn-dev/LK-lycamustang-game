@if (!$recipe)
    Invalid recipe selected.
@elseif ($recipe->users_count)
    <p>{{ $recipe->users_count }} user{{ $recipe->users_count == 1 ? ' has' : 's have' }} unlocked <strong>{{ $recipe->name }}</strong>, so it can't be deleted. You can hide it instead: untick "Visible" on the edit page.</p>
@elseif ($usedWhere)
    <p><strong>{{ $recipe->name }}</strong> is still used by {{ $usedWhere }}. Remove it there before deleting it.</p>
@else
    {!! Form::open(['url' => 'admin/data/recipes/delete/' . $recipe->id]) !!}

    <p>You are about to delete the recipe <strong>{{ $recipe->name }}</strong>. This can't be undone.</p>

    <div class="text-right">
        {!! Form::submit('Delete Recipe', ['class' => 'btn btn-danger']) !!}
    </div>

    {!! Form::close() !!}
@endif
