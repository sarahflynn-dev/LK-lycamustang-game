<ul>
    <li class="sidebar-header"><a href="{{ url(__('dailies.dailies')) }}" class="card-link">{{ ucfirst(__('dailies.dailies')) }}</a></li>

    <li class="sidebar-section">
        <div class="sidebar-section-header">{{ ucfirst(__('dailies.dailies')) }}</div>
        @foreach ($dailies as $sidebarDaily)
            <div class="sidebar-item">
                <a href="{{ $sidebarDaily->url }}" class="{{ set_active(__('dailies.dailies') . '/' . $sidebarDaily->id) }}">
                    @if (!$sidebarDaily->is_active)
                        <i class="fas fa-eye-slash mr-1" title="Hidden from members"></i>
                    @endif{{ $sidebarDaily->name }}
                </a>
            </div>
        @endforeach
    </li>
</ul>
