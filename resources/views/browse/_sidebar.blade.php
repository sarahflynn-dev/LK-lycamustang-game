<ul>
    <li class="sidebar-header"><a href="{{ url('masterlist') }}" class="card-link">Masterlist</a></li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Masterlist</div>
        <div class="sidebar-item"><a href="{{ url('masterlist') }}" class="{{ set_active('masterlist*') }}">Mustangs</a></div>
        <div class="sidebar-item"><a href="{{ url('genos') }}" class="{{ set_active('genos*') }}">Genos</a></div>
        <div class="sidebar-item"><a href="{{ url('handlers') }}" class="{{ set_active('handlers*') }}">Handlers</a></div>
        <div class="sidebar-item"><a href="{{ url('facilities') }}" class="{{ set_active('facilities*') }}">Facilities</a></div>
        @if (Auth::check() && Settings::get('likes_leaderboard'))
            <div class="sidebar-item"><a href="{{ url('likes-leaderboard') }}" class="{{ set_active('likes-leaderboard*') }}">{{ ucfirst(__('likes.likes')) }} Leaderboard</a></div>
        @endif
    </li>
    @if (isset($sublists) && $sublists->count() > 0)
        <li class="sidebar-section">
            <div class="sidebar-section-header">Sub Masterlists</div>
            @foreach ($sublists as $sublist)
                <div class="sidebar-item"><a href="{{ url('sublist/' . $sublist->key) }}" class="{{ set_active('sublist/' . $sublist->key) }}">{{ $sublist->name }}</a></div>
            @endforeach
        </li>
    @endif
</ul>
