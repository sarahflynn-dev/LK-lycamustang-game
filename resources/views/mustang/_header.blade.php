@if (!$mustang->is_geno && config('lorekeeper.extensions.previous_and_next_mustangs.display') && isset($extPrevAndNextBtnsUrl))
    @if ($extPrevAndNextBtns['prevCharName'] || $extPrevAndNextBtns['nextCharName'])
        <div class="row mb-4">
            @if ($extPrevAndNextBtns['prevCharName'])
                <div class="col text-left mb-2 mb-md-0">
                    <a class="btn btn-outline-success text-success" href="{{ $extPrevAndNextBtns['prevCharUrl'] }}{!! $extPrevAndNextBtnsUrl !!}">
                        <i class="fas fa-angle-double-left"></i> Previous Mustang ・ <span class="text-primary text-break text-wrap">{!! $extPrevAndNextBtns['prevCharName'] !!}</span>
                    </a>
                </div>
            @endif
            @if ($extPrevAndNextBtns['nextCharName'])
                <div class="col text-right">
                    <a class="btn btn-outline-success text-success" href="{{ $extPrevAndNextBtns['nextCharUrl'] }}{!! $extPrevAndNextBtnsUrl !!}">
                        <span class="text-primary text-break text-wrap">{!! $extPrevAndNextBtns['nextCharName'] !!}</span> ・ Next Mustang <i class="fas fa-angle-double-right"></i><br />
                    </a>
                </div>
            @endif
        </div>
    @endif
@endif
<div class="mustang-masterlist-categories">
    @if (!$mustang->is_geno)
        {!! $mustang->category->displayName !!} ・ {!! $mustang->image->species->displayName !!}
        @if ($mustang->image->rarity_id)
            ・ {!! $mustang->image->rarity->displayName !!}
        @endif
    @else
        Geno @if ($mustang->image->species_id)
            ・ {!! $mustang->image->species->displayName !!}
            @endif @if ($mustang->image->rarity_id)
                ・ {!! $mustang->image->rarity->displayName !!}
            @endif
        @endif
</div>
<h1 class="mb-0">
    @if (config('lorekeeper.extensions.mustang_status_badges'))
        <!-- mustang trade/gift status badges -->
        <div class="float-right">
            <span class="btn {{ $mustang->is_trading ? 'badge-success' : 'badge-danger' }} float-right ml-2" data-toggle="tooltip" title="{{ $mustang->is_trading ? 'OPEN for sale and trade offers.' : 'CLOSED for sale and trade offers.' }}"><i
                    class="fas fa-comments-dollar"></i></span>
            @if (!$mustang->is_geno)
                <span class="btn {{ $mustang->is_gift_writing_allowed == 1 ? 'badge-success' : ($mustang->is_gift_writing_allowed == 2 ? 'badge-warning text-light' : 'badge-danger') }} float-right ml-2" data-toggle="tooltip"
                    title="{{ $mustang->is_gift_writing_allowed == 1 ? 'OPEN for gift writing.' : ($mustang->is_gift_writing_allowed == 2 ? 'PLEASE ASK before gift writing.' : 'CLOSED for gift writing.') }}"><i class="fas fa-file-alt"></i></span>
                <span class="btn {{ $mustang->is_gift_art_allowed == 1 ? 'badge-success' : ($mustang->is_gift_art_allowed == 2 ? 'badge-warning text-light' : 'badge-danger') }} float-right ml-2" data-toggle="tooltip"
                    title="{{ $mustang->is_gift_art_allowed == 1 ? 'OPEN for gift art.' : ($mustang->is_gift_art_allowed == 2 ? 'PLEASE ASK before gift art.' : 'CLOSED for gift art.') }}"><i class="fas fa-pencil-ruler"></i></span>
            @endif
        </div>
    @endif
    @if (!$mustang->is_geno)
        @include('widgets._likes', ['likeable' => $mustang, 'likeUrl' => $mustang->url.'/like'])
    @endif
    @if ($mustang->is_visible && Auth::check() && $mustang->user_id != Auth::user()->id)
        <?php $bookmark = Auth::user()->hasBookmarked($mustang); ?>
        <a href="#" class="btn btn-outline-info float-right bookmark-button ml-2" data-id="{{ $bookmark ? $bookmark->id : 0 }}" data-mustang-id="{{ $mustang->id }}"><i class="fas fa-bookmark"></i>
            {{ $bookmark ? 'Edit Bookmark' : 'Bookmark' }}</a>
    @endif
    @if (config('lorekeeper.extensions.mustang_TH_profile_link') && $mustang->profile->link)
        <a class="btn btn-outline-info float-right" data-mustang-id="{{ $mustang->id }}" href="{{ $mustang->profile->link }}"><i class="fas fa-home"></i> Profile</a>
    @endif
    @if (!$mustang->is_visible)
        <i class="fas fa-eye-slash"></i>
    @endif
    {!! $mustang->displayName !!}
    @if (!$mustang->is_geno)
        <i data-toggle="tooltip" title="Click to Copy the Mustang Code" id="copy" style="font-size: 14px; vertical-align: middle;" class="far fa-copy text-small"></i>
    @endif
</h1>
<div class="mb-3">
    Owned by {!! $mustang->displayOwner !!}
</div>


<script>
    $('#copy').on('click', async (e) => {
        await window.navigator.clipboard.writeText("{{ $mustang->slug }}");
        e.currentTarget.classList.remove('toCopy');
        e.currentTarget.classList.add('toCheck');
        setTimeout(() => {
            e.currentTarget.classList.remove('toCheck');
            e.currentTarget.classList.add('toCopy');
        }, 2000);
    });
</script>
