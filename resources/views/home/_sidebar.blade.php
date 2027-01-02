<ul>
    <li class="sidebar-header"><a href="{{ url('/') }}" class="card-link"><i class="fas fa-home fa-fw" aria-hidden="true"></i>Home</a></li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Inventory</div>
        <div class="sidebar-item"><a href="{{ url('mustangs') }}" class="{{ set_active('mustangs') }}"><i class="fas fa-horse-head fa-fw" aria-hidden="true"></i>{{ Auth::user()->isWildHerd ? 'My Herd' : 'My Facility' }}</a></div>
        <div class="sidebar-item"><a href="{{ url('mustangs/genos') }}" class="{{ set_active('mustangs/genos') }}"><i class="fas fa-dna fa-fw" aria-hidden="true"></i>My Genos</a></div>
        <div class="sidebar-item"><a href="{{ url('characters') }}" class="{{ set_active('characters*') }}"><i class="fas fa-users fa-fw" aria-hidden="true"></i>My Characters</a></div>
        <div class="sidebar-item"><a href="{{ url('character-creator') }}" class="{{ set_active('character-creator*') }}"><i class="fas fa-palette fa-fw" aria-hidden="true"></i>Character Creator</a></div>
        <div class="sidebar-item"><a href="{{ url('inventory') }}" class="{{ set_active('inventory*') }}"><i class="fas fa-box-open fa-fw" aria-hidden="true"></i>Inventory</a></div>
        <div class="sidebar-item"><a href="{{ url('crafting') }}" class="{{ set_active('crafting*') }}"><i class="fas fa-hammer fa-fw" aria-hidden="true"></i>Crafting</a></div>
        <div class="sidebar-item"><a href="{{ url('bank') }}" class="{{ set_active('bank*') }}"><i class="fas fa-wallet fa-fw" aria-hidden="true"></i>Wallet</a></div>
        <div class="sidebar-item"><a href="{{ url(__('showcase.showcases')) }}" class="{{ set_active(__('showcase.showcases') . '*') }}"><i class="fas fa-trophy fa-fw" aria-hidden="true"></i>My {{ ucfirst(__('showcase.showcases')) }}</a></div>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Activity</div>
        <div class="sidebar-item"><a href="{{ url('patrols') }}" class="{{ set_active('patrols*') }}"><i class="fas fa-route fa-fw" aria-hidden="true"></i>Trail Patrols</a></div>
        <div class="sidebar-item"><a href="{{ url('sightings') }}" class="{{ set_active('sightings*') }}"><i class="fas fa-binoculars fa-fw" aria-hidden="true"></i>Sightings</a></div>
        <div class="sidebar-item"><a href="{{ url('imports') }}" class="{{ set_active('imports*') }}"><i class="fas fa-certificate fa-fw" aria-hidden="true"></i>Imports</a></div>
        <div class="sidebar-item"><a href="{{ url('submissions') }}" class="{{ set_active('submissions*') }}"><i class="fas fa-map-signs fa-fw" aria-hidden="true"></i>Mission Entries</a></div>
        <div class="sidebar-item"><a href="{{ url('claims') }}" class="{{ set_active('claims*') }}"><i class="fas fa-file-invoice fa-fw" aria-hidden="true"></i>Claims</a></div>
        <div class="sidebar-item"><a href="{{ url('mustangs/transfers/incoming') }}" class="{{ set_active('mustangs/transfers*') }}"><i class="fas fa-exchange-alt fa-fw" aria-hidden="true"></i>Transfers</a></div>
        <div class="sidebar-item"><a href="{{ url('breeding-slots') }}" class="{{ set_active('breeding-slots*') }}"><i class="fas fa-ticket-alt fa-fw" aria-hidden="true"></i>Breeding Slots</a></div>
        <div class="sidebar-item"><a href="{{ url('trades/open') }}" class="{{ set_active('trades/open*') }}"><i class="fas fa-handshake fa-fw" aria-hidden="true"></i>Trades</a></div>
        <div class="sidebar-item"><a href="{{ url('comments/liked') }}" class="{{ set_active('comments/liked*') }}"><i class="fas fa-heart fa-fw" aria-hidden="true"></i>Liked Comments</a></div>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Reports</div>
        <div class="sidebar-item"><a href="{{ url('reports') }}" class="{{ set_active('reports*') }}"><i class="far fa-flag fa-fw" aria-hidden="true"></i>Reports</a></div>
    </li>
</ul>
