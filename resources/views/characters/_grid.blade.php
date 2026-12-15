<div class="character-grid mb-4" @isset($id) id="{{ $id }}" @endisset>
    @foreach ($characters as $character)
        <div class="character-card" data-id="{{ $character->id }}">
            <a href="{{ $character->url }}" class="character-portrait">@include('characters._portrait')</a>
            <div class="h5 mt-2 mb-0">
                @if ($character->hiddenReason)
                    <i class="fas fa-eye-slash" data-toggle="tooltip" title="{{ $character->hiddenReason }}"></i>
                @endif
                {!! $character->displayName !!}
            </div>
            @if ($character->category)
                <div class="small">{!! $character->category->displayName !!}</div>
            @endif
            @if ($showOwner ?? false)
                <div class="small">{!! $character->user->displayName !!}</div>
            @endif
        </div>
    @endforeach
</div>
