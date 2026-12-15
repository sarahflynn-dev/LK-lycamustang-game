{{-- A banner header: the page title over a landscape banner uploaded in Admin > Site Images.
     Used as a component: @component('layouts._page_banner', ['banner' => 'home', 'title' => ..., 'subtitle' => ..., 'breadcrumbs' => [...]])
     with an optional @slot('aside') for buttons or a card on the right. --}}
@php
    $bannerImage = App\Models\SiteBanner::resolve($banner ?? 'default');
@endphp
<header class="page-banner {{ $bannerImage ? 'has-image' : '' }}" style="{{ $bannerImage?->css }}">
    <div class="page-banner-inner">
        <div class="page-banner-text">
            @if (!empty($breadcrumbs))
                {!! breadcrumbs($breadcrumbs) !!}
            @endif
            <h1 class="page-banner-title">{!! $title !!}</h1>
            @if (!empty($subtitle))
                <p class="page-banner-subtitle">{!! $subtitle !!}</p>
            @endif
        </div>
        @if (!empty($aside) && trim($aside) !== '')
            <div class="page-banner-aside">{{ $aside }}</div>
        @endif
    </div>
</header>
