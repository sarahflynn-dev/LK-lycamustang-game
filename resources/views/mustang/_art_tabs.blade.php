{{-- The mustang's art, with a tab for each kind under it. Only the base artwork shows outside the mustang's own pages --}}
@php
    $artTabs = $mustang->artTabs(Auth::user());
    $artKey = 'art-' . $mustang->id;
@endphp
<div class="mustang-art" id="{{ $artKey }}">
    <div class="tab-content text-center">
        @foreach ($artTabs as $key => $art)
            <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="{{ $artKey }}-{{ $key }}" role="tabpanel" aria-labelledby="{{ $artKey }}-{{ $key }}-tab">
                <a href="{{ $art['url'] }}" data-lightbox="{{ $artKey }}" data-title="{{ $mustang->fullName }}: {{ $art['label'] }}" @isset($art['external']) rel="noopener noreferrer" @endisset>
                    @if (!empty($art['layers']))
                        <span class="art-stack">
                    @endif
                    <img src="{{ $art['url'] }}" class="image {{ $imageClass ?? '' }}" {!! $art['backdrop'] ?? '' !!} alt="{{ $mustang->fullName }}: {{ $art['label'] }}"
                        @isset($art['external']) referrerpolicy="no-referrer" loading="lazy" onerror="lwArtFailed(this)" @endisset />
                    @if (!empty($art['layers']))
                        {{-- Equipped tack, drawn over the base artwork in the owner's order --}}
                        @foreach ($art['layers'] as $layer)
                            <img src="{{ $layer }}" class="art-layer" alt="" aria-hidden="true" />
                        @endforeach
                        </span>
                    @endif
                </a>
                @if ($art['credit'])
                    <div class="small text-muted mt-1">Art by {!! $art['credit'] !!}</div>
                @endif
                @if (!empty($art['full']))
                    <div class="small text-muted">You are viewing the full-size image. <a href="{{ $mustang->image->imageUrl }}">View watermarked image</a>?</div>
                @endif
            </div>
        @endforeach
    </div>
    @if (count($artTabs) > 1)
        <ul class="nav nav-pills justify-content-center mt-2 mustang-art-tabs" role="tablist">
            @foreach ($artTabs as $key => $art)
                <li class="nav-item">
                    <a class="nav-link {{ $loop->first ? 'active' : '' }}" id="{{ $artKey }}-{{ $key }}-tab" data-toggle="tab" href="#{{ $artKey }}-{{ $key }}" role="tab"
                        aria-controls="{{ $artKey }}-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $art['label'] }}</a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
<script>
    // Linked art lives on another site and can break. If it does, its tab is removed and the next one is shown
    window.lwArtFailed = window.lwArtFailed || function(img) {
        var $pane = $(img).closest('.tab-pane');
        var $art = $pane.closest('.mustang-art');
        var $tab = $art.find('[href="#' + $pane.attr('id') + '"]').closest('.nav-item');
        var wasActive = $pane.hasClass('active');
        $pane.remove();
        $tab.remove();
        if (wasActive) {
            $art.find('.tab-pane').first().addClass('show active');
            $art.find('.nav-link').first().addClass('active').attr('aria-selected', 'true');
        }
        if ($art.find('.nav-item').length < 2) {
            $art.find('.mustang-art-tabs').remove();
        }
    };
</script>
