{{-- One showcase in a grid. Needs $showcase (withSum('visibleStock', 'quantity')); $showOwner. --}}
@php $itemTotal = (int) $showcase->visible_stock_sum_quantity; @endphp
<div class="col-md-3 col-6 mb-4 text-center showcase-card">
    <a href="{{ $showcase->url }}" class="showcase-card-image">
        @if ($showcase->has_image)
            <img src="{{ $showcase->showcaseImageUrl }}" alt="{{ $showcase->name }}" />
        @else
            <i class="fas fa-trophy" aria-hidden="true"></i>
        @endif
    </a>
    <div class="mt-2">
        @if (!$showcase->is_active)
            <i class="fas fa-eye-slash" data-toggle="tooltip" title="Hidden"></i>
        @endif
        <a href="{{ $showcase->url }}" class="h5 mb-0">{{ $showcase->name }}</a>
    </div>
    @if ($showOwner ?? true)
        <div class="small">by {!! $showcase->user->displayName !!}</div>
    @endif
    <div class="small text-muted">{{ $itemTotal }} {{ $itemTotal == 1 ? 'item' : 'items' }}</div>
</div>
