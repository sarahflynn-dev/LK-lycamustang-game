@if ($character->imageUrl)
    <img src="{{ $character->imageUrl }}" {!! $character->backdrop !!} alt="{{ $character->name }}" loading="lazy" />
@else
    <span class="character-placeholder" role="img" aria-label="No picture yet"><i class="fas fa-user"></i></span>
@endif
