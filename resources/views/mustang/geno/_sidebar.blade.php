<ul>
    <li class="sidebar-header"><a href="{{ $mustang->url }}" class="card-link"><i class="fas fa-dna fa-fw" aria-hidden="true"></i>{{ $mustang->fullName }}</a></li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Mustang</div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/profile' }}" class="{{ set_active('geno/' . $mustang->id . '/profile') }}"><i class="fas fa-id-card fa-fw" aria-hidden="true"></i>Profile</a></div>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">History</div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/change-log' }}" class="{{ set_active('geno/' . $mustang->id . '/change-log') }}"><i class="fas fa-clock-rotate-left fa-fw" aria-hidden="true"></i>Change Log</a></div>
        <div class="sidebar-item"><a href="{{ $mustang->url . '/ownership' }}" class="{{ set_active('geno/' . $mustang->id . '/ownership') }}"><i class="fas fa-users fa-fw" aria-hidden="true"></i>Ownership History</a></div>
    </li>
    @if (Auth::check() && (Auth::user()->id == $mustang->user_id || Auth::user()->hasPower('manage_mustangs')))
        <li class="sidebar-section">
            <div class="sidebar-section-header">Settings</div>
            <div class="sidebar-item"><a href="{{ $mustang->url . '/profile/edit' }}" class="{{ set_active('geno/' . $mustang->id . '/profile/edit') }}"><i class="fas fa-pen fa-fw" aria-hidden="true"></i>Edit Profile</a></div>
            <div class="sidebar-item"><a href="{{ $mustang->url . '/transfer' }}" class="{{ set_active('geno/' . $mustang->id . '/transfer') }}"><i class="fas fa-right-left fa-fw" aria-hidden="true"></i>Transfer</a></div>
            @if (Auth::user()->id == $mustang->user_id)
                <div class="sidebar-item"><a href="{{ $mustang->url . '/studio' }}" class="{{ set_active('geno/' . $mustang->id . '/studio') }}"><i class="fas fa-flask fa-fw" aria-hidden="true"></i>Geno Studio</a></div>
                <div class="sidebar-item"><a href="{{ $mustang->url . '/approval' }}" class="{{ set_active('geno/' . $mustang->id . '/approval') }}"><i class="fas fa-palette fa-fw" aria-hidden="true"></i>Finalize Design</a></div>
            @endif
        </li>
    @endif
</ul>
