<ul>
    <li class="sidebar-header"><a href="{{ url('/') }}" class="card-link">Home</a></li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Inventory</div>
        <div class="sidebar-item"><a href="{{ url('mustangs') }}" class="{{ set_active('mustangs') }}">{{ Auth::user()->isWildHerd ? 'My Herd' : 'My Mustangs' }}</a></div>
        @if (!Auth::user()->isWildHerd)
            <div class="sidebar-item"><a href="{{ url('mustangs/facility') }}" class="{{ set_active('mustangs/facility') }}">My Facility</a></div>
        @endif
        <div class="sidebar-item"><a href="{{ url('mustangs/genos') }}" class="{{ set_active('mustangs/genos') }}">My Genos</a></div>
        <div class="sidebar-item"><a href="{{ url('characters') }}" class="{{ set_active('characters*') }}">My Characters</a></div>
        <div class="sidebar-item"><a href="{{ url('inventory') }}" class="{{ set_active('inventory*') }}">Inventory</a></div>
        <div class="sidebar-item"><a href="{{ url('bank') }}" class="{{ set_active('bank*') }}">Wallet</a></div>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Activity</div>
        <div class="sidebar-item"><a href="{{ url('sightings') }}" class="{{ set_active('sightings*') }}">Sightings</a></div>
        <div class="sidebar-item"><a href="{{ url('submissions') }}" class="{{ set_active('submissions*') }}">Mission Entries</a></div>
        <div class="sidebar-item"><a href="{{ url('claims') }}" class="{{ set_active('claims*') }}">Claims</a></div>
        <div class="sidebar-item"><a href="{{ url('mustangs/transfers/incoming') }}" class="{{ set_active('mustangs/transfers*') }}">Transfers</a></div>
        <div class="sidebar-item"><a href="{{ url('trades/open') }}" class="{{ set_active('trades/open*') }}">Trades</a></div>
        <div class="sidebar-item"><a href="{{ url('comments/liked') }}" class="{{ set_active('comments/liked*') }}">Liked Comments</a></div>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Reports</div>
        <div class="sidebar-item"><a href="{{ url('reports') }}" class="{{ set_active('reports*') }}">Reports</a></div>
    </li>
</ul>
