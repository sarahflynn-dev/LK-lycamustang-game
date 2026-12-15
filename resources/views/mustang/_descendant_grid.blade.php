<div class="character-grid mb-3">
    @foreach ($mustangs as $descendant)
        <div class="character-card">
            <a href="{{ $descendant->url }}" class="character-portrait"><img src="{{ $descendant->image->thumbnailUrl }}" class="mustang-thumb" {!! $descendant->backdrop !!} alt="{{ $descendant->fullName }}" /></a>
            <div class="h5 mt-2 mb-0">
                @if (!$descendant->is_visible)
                    <i class="fas fa-eye-slash" data-toggle="tooltip" title="Hidden by staff"></i>
                @endif
                {!! $descendant->displayName !!}
            </div>
            @if ($descendant->is_geno)
                <div class="small">Geno</div>
            @endif
        </div>
    @endforeach
</div>
