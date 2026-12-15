@php $sidebarCreators = \App\Models\CharacterCreator\CharacterCreator::visible(Auth::user())->orderBy('sort', 'DESC')->get(); @endphp
<ul>
    <li class="sidebar-header"><a href="{{ url('character-creator') }}" class="card-link">Character Creator</a></li>
    @auth
        <li class="sidebar-section">
            <div class="sidebar-section-header">Mine</div>
            <div class="sidebar-item"><a href="{{ url('character-creator/pictures') }}" class="{{ set_active('character-creator/pictures') }}">My Pictures</a></div>
            <div class="sidebar-item"><a href="{{ url('characters') }}">My Characters</a></div>
        </li>
    @endauth
    @if ($sidebarCreators->count())
        <li class="sidebar-section">
            <div class="sidebar-section-header">Creators</div>
            @foreach ($sidebarCreators as $sidebarCreator)
                <div class="sidebar-item">
                    <a href="{{ $sidebarCreator->url }}" class="{{ set_active('character-creator/' . $sidebarCreator->id . '*') }}">
                        @if (!$sidebarCreator->is_visible)
                            <i class="fas fa-eye-slash mr-1" title="Hidden from members"></i>
                        @endif{{ $sidebarCreator->name }}
                    </a>
                </div>
            @endforeach
        </li>
    @endif
</ul>
