<ul>
    <li class="sidebar-header"><a href="{{ $mustang->url }}" class="card-link">{{ $mustang->fullName }}</a></li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Mustang</div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/profile' }}" class="{{ set_active('geno/' . $mustang->id . '/profile') }}">Profile</a></div>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">History</div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/change-log' }}" class="{{ set_active('geno/' . $mustang->id . '/change-log') }}">Change Log</a></div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/ownership' }}" class="{{ set_active('geno/' . $mustang->id . '/ownership') }}">Ownership History</a></div>
    </li>
    @if (Auth::check() && (Auth::user()->id == $mustang->user_id || Auth::user()->hasPower('manage_mustangs')))
        <li class="sidebar-section">
            <div class="sidebar-section-header">Settings</div>
            <div class="sidebar-item"><a href="{{ $mustang->url . '/profile/edit' }}" class="{{ set_active('geno/' . $mustang->id . '/profile/edit') }}">Edit Profile</a></div>
            <div class="sidebar-item"><a href="{{ $mustang->url . '/transfer' }}" class="{{ set_active('geno/' . $mustang->id . '/transfer') }}">Transfer</a></div>
            @if (Auth::user()->id == $mustang->user_id)
                <div class="sidebar-item"><a href="{{ $mustang->url . '/approval' }}" class="{{ set_active('geno/' . $mustang->id . '/approval') }}">Submit Geno Design</a></div>
            @endif
        </li>
    @endif
</ul>
