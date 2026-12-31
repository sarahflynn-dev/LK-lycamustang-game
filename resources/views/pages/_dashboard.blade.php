{{-- The logged-in Home page, under the banner: mustangs and inventory on the left, wallet and account on the right --}}
@php
    $user = Auth::user();
@endphp
<div class="row dashboard">
    <div class="col-xl-7 mb-4">
        @if ($dashboard['steps'])
            @include('pages._getting_started', ['steps' => $dashboard['steps']])
        @endif
        {{-- Mustangs, characters and transfers --}}
        <section class="dashboard-section">
            <div class="dashboard-section-head">
                <h2>Dashboard</h2>
            </div>
            <div class="dashboard-rows">
                @foreach ([
                    ['title' => 'Mustangs', 'url' => 'mustangs', 'icon' => 'fa-horse-head'],
                    ['title' => 'Undesigned Genos', 'url' => 'mustangs/genos', 'icon' => 'fa-dna'],
                    ['title' => 'Handlers', 'url' => 'characters', 'icon' => 'fa-users'],
                ] as $row)
                    <a href="{{ url($row['url']) }}" class="dashboard-row">
                        <span class="dashboard-row-text"><strong>@if (!empty($row['icon']))<i class="fas {{ $row['icon'] }} fa-fw dashboard-row-icon" aria-hidden="true"></i>@endif{{ $row['title'] }}</strong></span>
                        <i class="fas fa-chevron-right dashboard-chevron" aria-hidden="true"></i>
                    </a>
                @endforeach
                {{-- Transfers only show when one is waiting for an answer --}}
                @if ($dashboard['transfers'])
                    <div class="dashboard-row">
                        <span class="dashboard-count">{{ $dashboard['transfers'] }}</span>
                        <span class="dashboard-row-text">
                            <strong>Transfers</strong>
                            <small>{{ $dashboard['transfers'] == 1 ? 'One transfer is' : $dashboard['transfers'] . ' transfers are' }} waiting for your answer</small>
                        </span>
                        <a href="{{ url('mustangs/transfers/incoming') }}" class="btn btn-primary">Respond</a>
                    </div>
                @endif
            </div>
        </section>

        {{-- Inventory --}}
        <section class="dashboard-section">
            <div class="dashboard-section-head">
                <h2><a href="{{ url('inventory') }}">Inventory</a></h2>
                <div class="dashboard-section-links">
                    <a href="{{ $user->url . '/item-logs' }}">Item logs</a>
                    <a href="{{ url('inventory') }}">View all items</a>
                </div>
            </div>
            @if ($dashboard['items']->count())
                <div class="dashboard-tiles">
                    @foreach ($dashboard['items'] as $stack)
                        <a href="{{ url('inventory') }}" class="dashboard-tile" title="{{ $stack->item->name }}">
                            <span class="dashboard-tile-count">&times;{{ $stack->count }}</span>
                            @if ($stack->item->imageUrl)
                                <img src="{{ $stack->item->imageUrl }}" alt="" />
                            @else
                                <i class="fas fa-box-open" aria-hidden="true"></i>
                            @endif
                            <span class="dashboard-tile-name">{!! $stack->item->iconName !!}</span>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="text-muted">Your inventory is empty.</p>
            @endif
        </section>

        @if ($sightings->count())
            @include('sightings._feed')
        @endif
    </div>

    <div class="col-xl-5">
        {{-- Wallet --}}
        <div class="card dashboard-wallet mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h2><a href="{{ url('bank') }}">Wallet</a></h2>
                        @if ($dashboard['currency'])
                            <div class="dashboard-balance">{{ number_format($dashboard['currency']->quantity) }}</div>
                            <div class="text-muted">{{ $dashboard['currency']->name }}</div>
                        @else
                            <p class="text-muted">No currency yet.</p>
                        @endif
                    </div>
                </div>
                @if ($dashboard['logs']->count())
                    <ul class="dashboard-logs">
                        @foreach ($dashboard['logs'] as $log)
                            @php $incoming = $log->recipient_type == 'User' && $log->recipient_id == $user->id; @endphp
                            <li>
                                <span>{{ ucfirst(strtolower($log->log_type)) }}</span>
                                <span class="{{ $incoming ? 'text-success' : 'text-primary' }} font-weight-bold">{{ $incoming ? '+' : '−' }}{{ number_format($log->quantity) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="dashboard-buttons">
                    <a href="{{ url('bank') }}" class="btn btn-primary">Open wallet</a>
                    <a href="{{ $user->url . '/currency-logs' }}" class="btn btn-outline-primary">Transactions</a>
                </div>
            </div>
        </div>

        {{-- Account --}}
        <section class="dashboard-section">
            <h2>Account</h2>
            <div class="dashboard-links">
                <a href="{{ $user->url }}"><i class="far fa-user fa-fw" aria-hidden="true"></i><span>Profile</span><i class="fas fa-chevron-right dashboard-chevron" aria-hidden="true"></i></a>
                <a href="{{ url('trades/open') }}"><i class="fas fa-exchange-alt fa-fw" aria-hidden="true"></i><span>Trades</span>
                    @if ($dashboard['trades'])
                        <span class="badge badge-pill badge-primary">{{ $dashboard['trades'] }} new</span>
                    @endif
                    <i class="fas fa-chevron-right dashboard-chevron" aria-hidden="true"></i>
                </a>
                <a href="{{ url('account/settings') }}"><i class="fas fa-cog fa-fw" aria-hidden="true"></i><span>Settings</span><i class="fas fa-chevron-right dashboard-chevron" aria-hidden="true"></i></a>
            </div>
        </section>
    </div>
</div>

@include('widgets._recent_gallery_submissions', ['gallerySubmissions' => $gallerySubmissions])
