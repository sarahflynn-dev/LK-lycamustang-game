@php
    $siteStatus = App\Models\SiteStatus::current();
@endphp
@if ($siteStatus->is_active && $siteStatus->message)
    <div class="site-shell site-status" role="status">
        <div class="alert alert-{{ $siteStatus->style }}">
            @if ($siteStatus->link)
                <a href="{{ url($siteStatus->link) }}">{{ $siteStatus->message }}</a>
            @else
                <span>{{ $siteStatus->message }}</span>
            @endif
        </div>
    </div>
@endif
