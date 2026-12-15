{{-- Crafting System extension: a recipe card. Pass $recipe; optional $free, $known, $craftButton. --}}
<div class="card mb-3 recipe-card">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-start">
            @if ($recipe->imageUrl)
                <a href="{{ $recipe->url }}" class="recipe-image mr-3 mb-2"><img src="{{ $recipe->imageUrl }}" alt="" /></a>
            @endif
            <div class="flex-grow-1">
                <h4 class="mb-1">
                    {!! $recipe->displayName !!}
                    @if (!$recipe->is_visible)
                        <i class="fas fa-eye-slash small" data-toggle="tooltip" title="Hidden from members"></i>
                    @endif
                    @if ($recipe->needs_unlocking)
                        @if (!empty($known))
                            <span class="badge badge-success align-middle">Unlocked</span>
                        @else
                            <span class="badge badge-secondary align-middle"><i class="fas fa-lock"></i> Needs unlocking</span>
                        @endif
                    @endif
                </h4>
                @if ($recipe->parsed_description)
                    <div class="parsed-text mb-2">{!! $recipe->parsed_description !!}</div>
                @endif
            </div>
            @if (!empty($craftButton))
                <a href="{{ $recipe->craftUrl }}" class="btn btn-primary ml-auto mb-2"><i class="fas fa-hammer"></i> Craft</a>
            @endif
        </div>
        @include('recipes._details', ['recipe' => $recipe, 'free' => $free ?? null])
    </div>
</div>
