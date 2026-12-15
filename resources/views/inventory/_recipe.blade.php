@php $recipeOptions = Auth::check() ? $tag->service->options($tag, Auth::user()) : collect(); @endphp
<li class="list-group-item">
    <a class="card-title h5 collapse-title" data-toggle="collapse" href="#learnRecipeForm"> Learn a Recipe</a>
    <div id="learnRecipeForm" class="collapse">
        {!! Form::hidden('tag', $tag->tag) !!}
        @if ($recipeOptions->count())
            <p>Each one used teaches you a random recipe you don't know yet, from:
                {!! $recipeOptions->take(10)->map(fn($r) => $r->displayName)->implode(', ') !!}{{ $recipeOptions->count() > 10 ? ', and ' . ($recipeOptions->count() - 10) . ' more' : '' }}.
                The item is used up.</p>
            <div class="text-right">
                {!! Form::button('Learn', ['class' => 'btn btn-primary', 'name' => 'action', 'value' => 'act', 'type' => 'submit']) !!}
            </div>
        @else
            <p class="mb-0">You already know every recipe this item can teach.</p>
        @endif
    </div>
</li>
