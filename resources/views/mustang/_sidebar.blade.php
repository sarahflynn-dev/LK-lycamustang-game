<ul>
    <li class="sidebar-header"><a href="{{ $mustang->url }}" class="card-link">{{ $mustang->slug }}</a></li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Mustang</div>
        <div class="sidebar-item"><a href="{{ $mustang->url }}" class="{{ set_active('mustang/' . $mustang->slug) }}">Information</a></div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/profile' }}" class="{{ set_active('mustang/' . $mustang->slug . '/profile') }}">Profile</a></div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/gallery' }}" class="{{ set_active('mustang/' . $mustang->slug . '/gallery') }}">Gallery</a></div>
        @if ($mustang->lineageRestriction < 2)
            <div class="sidebar-item"><a href="{{ $mustang->url . '/lineage' }}" class="{{ set_active('mustang/' . $mustang->slug . '/lineage') }}">Lineage</a></div>
        @endif
        <div class="sidebar-item"><a href="{{ $mustang->url . '/breeding-slots' }}" class="{{ set_active('mustang/' . $mustang->slug . '/breeding-slots') }}">Breeding Slots</a></div>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">History</div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/images' }}" class="{{ set_active('mustang/' . $mustang->slug . '/images') }}">Images</a></div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/change-log' }}" class="{{ set_active('mustang/' . $mustang->slug . '/change-log') }}">Change Log</a></div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/ownership' }}" class="{{ set_active('mustang/' . $mustang->slug . '/ownership') }}">Ownership History</a></div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/item-logs' }}" class="{{ set_active('mustang/' . $mustang->slug . '/item-logs') }}">Item Logs</a></div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/currency-logs' }}" class="{{ set_active('mustang/' . $mustang->slug . '/currency-logs') }}">Currency Logs</a></div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/submissions' }}" class="{{ set_active('mustang/' . $mustang->slug . '/submissions') }}">Mission Entries</a></div>
    </li>
    @if (Auth::check() && (Auth::user()->id == $mustang->user_id || Auth::user()->hasPower('manage_mustangs')))
        <li class="sidebar-section">
            <div class="sidebar-section-header">Settings</div>
            @if (Auth::user()->hasPower('manage_mustangs'))
                <div class="sidebar-item"><a href="{{ url('admin/mustang/' . $mustang->slug . '/edit') }}">Edit Mustang (Staff)</a></div>
            @endif
            <div class="sidebar-item"><a href="{{ $mustang->url . '/profile/edit' }}" class="{{ set_active('mustang/' . $mustang->slug . '/profile/edit') }}">Edit Profile</a></div>
            <div class="sidebar-item"><a href="{{ $mustang->url . '/transfer' }}" class="{{ set_active('mustang/' . $mustang->slug . '/transfer') }}">Transfer</a></div>
            @if (Auth::user()->id == $mustang->user_id)
                <div class="sidebar-item"><a href="{{ $mustang->url . '/approval' }}" class="{{ set_active('mustang/' . $mustang->slug . '/approval') }}">Registration</a></div>
            @endif
        </li>
    @endif
</ul>
