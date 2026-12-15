<ul>
    <li class="sidebar-header">
        <a href="{{ url('missions') }}" class="card-link">Missions</a>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Missions</div>
        <div class="sidebar-item"><a href="{{ url('missions/mission-categories') }}" class="{{ set_active('missions/mission-categories*') }}">Mission Categories</a></div>
        <div class="sidebar-item"><a href="{{ url('missions/missions') }}" class="{{ set_active('missions/missions*') }}">All Missions</a></div>
    </li>
</ul>
