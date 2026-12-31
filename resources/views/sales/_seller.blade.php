@if ($sales->seller_link || $sales->pm_seller || $sales->payment_platform)
    <dl class="sale-seller">
        @if ($sales->seller_link)
            <div>
                <dt>Seller</dt>
                <dd>
                    {!! $sales->seller?->displayName !!}
                    <a href="{{ $sales->seller_link }}" target="_blank" rel="noopener nofollow"><i class="fas {{ $sales->sellerSite == 'Ko-fi' ? 'fa-mug-hot' : 'fa-house' }}" aria-hidden="true"></i> {{ $sales->sellerSite }}</a>
                </dd>
            </div>
        @endif
        @if ($sales->pm_seller || $sales->payment_platform)
            <div>
                <dt>Payment</dt>
                <dd>
                    @if ($sales->payment_platform)
                        <span>{{ $sales->payment_platform }}</span>
                    @endif
                    @if ($sales->pm_seller)
                        <strong>PM Seller</strong>
                        @forelse ($sales->sellerHandles as $handle)
                            @if ($handle->url)
                                <a href="{{ $handle->url }}" target="_blank" rel="noopener nofollow"><i class="{{ $handle->config['icon'] ?? 'fas fa-link' }}" aria-hidden="true"></i> {{ $handle->alias }}</a>
                            @else
                                <span><i class="{{ $handle->config['icon'] ?? 'fas fa-link' }}" aria-hidden="true"></i> {{ $handle->alias }}</span>
                            @endif
                        @empty
                            {{-- The seller has unlinked or hidden their accounts since posting --}}
                            <span>through their {{ $sales->sellerSite ?? 'profile' }}</span>
                        @endforelse
                    @elseif (filter_var($sales->payment_tag, FILTER_VALIDATE_EMAIL))
                        <a href="mailto:{{ $sales->payment_tag }}">{{ $sales->payment_tag }}</a>
                    @elseif (Str::startsWith($sales->payment_tag, 'https://'))
                        <a href="{{ $sales->payment_tag }}" target="_blank" rel="noopener nofollow">Invoice Link ({{ parse_url($sales->payment_tag, PHP_URL_HOST) }})</a>
                    @else
                        <strong>{{ $sales->payment_tag }}</strong>
                    @endif
                </dd>
            </div>
        @endif
    </dl>
@endif
