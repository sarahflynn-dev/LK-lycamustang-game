@php
    $siteStatus = App\Models\SiteStatus::current();
@endphp
@if ($siteStatus->is_active && $siteStatus->message)
    <div class="site-shell site-status" role="status">
        <div class="alert alert-{{ $siteStatus->style }}">
            {{-- The message is HTML, cleaned when it was saved. A message with its own links isn't wrapped in the banner link, as links can't hold links --}}
            @if ($siteStatus->link && !str_contains($siteStatus->message, '<a '))
                <a href="{{ url($siteStatus->link) }}" class="site-status-message">{!! $siteStatus->message !!}</a>
            @else
                <div class="site-status-message">{!! $siteStatus->message !!}</div>
            @endif
        </div>
    </div>
@endif
