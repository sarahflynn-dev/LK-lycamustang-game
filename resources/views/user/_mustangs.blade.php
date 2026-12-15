@if ($mustangs->count())
    <div class="row">
        @foreach ($mustangs as $mustang)
            <div class="col-md-3 col-6 text-center mb-2">
                <div>
                    <a href="{{ $mustang->url }}"><img src="{{ $mustang->image->thumbnailUrl }}" class="img-thumbnail mustang-thumb" {!! $mustang->backdrop !!} alt="Thumbnail for {{ $mustang->fullName }}" /></a>
                </div>
                <div class="mt-1">
                    <a href="{{ $mustang->url }}" class="h5 mb-0">
                        @if (!$mustang->is_visible)
                            <i class="fas fa-eye-slash"></i>
                        @endif {{ Illuminate\Support\Str::limit($mustang->fullName, 20, $end = '...') }}
                    </a>
                </div>
                <div class="small">
                    {!! $mustang->image->species_id ? $mustang->image->species->displayName : 'No Species' !!} ・ {!! $mustang->image->rarity_id ? $mustang->image->rarity->displayName : 'No Rarity' !!}
                </div>
            </div>
        @endforeach
    </div>
@else
    <p>No {{ $geno ? 'Genos' : 'mustangs' }} found.</p>
@endif
