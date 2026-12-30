<ul>
    <li class="sidebar-header"><a href="{{ url('world') }}" class="card-link">Encyclopedia</a></li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Mustangs</div>
        <div class="sidebar-item"><a href="{{ url('world/genetics') }}" class="{{ set_active('world/genetics*') }}">Genetics</a></div>
        <div class="sidebar-item"><a href="{{ url('world/traits') }}?name=&species_id=none&subtype_id=none&rarity_id=none&feature_category_id=1&sort=category" class="{{ request('feature_category_id') == 1 ? set_active('world/traits') : '' }}">Coat Colors</a></div>
        <div class="sidebar-item"><a href="{{ url('world/species') }}" class="{{ set_active('world/species*') }}">Species</a></div>
        <div class="sidebar-item"><a href="{{ url('world/subtypes') }}" class="{{ set_active('world/subtypes*') }}">Builds</a></div>
        <div class="sidebar-item"><a href="{{ url('world/rarities') }}" class="{{ set_active('world/rarities*') }}">Rarities</a></div>
        <div class="sidebar-item"><a href="{{ url('world/trait-categories') }}" class="{{ set_active('world/trait-categories*') }}">Trait Categories</a></div>
        <div class="sidebar-item"><a href="{{ url('world/traits') }}" class="{{ request('feature_category_id') == 1 ? '' : set_active('world/traits*') }}">All Traits</a></div>
        <div class="sidebar-item"><a href="{{ url('world/mustang-categories') }}" class="{{ set_active('world/mustang-categories*') }}">Mustang Categories</a></div>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Items</div>
        <div class="sidebar-item"><a href="{{ url('world/item-categories') }}" class="{{ set_active('world/item-categories*') }}">Item Categories</a></div>
        <div class="sidebar-item"><a href="{{ url('world/items') }}" class="{{ set_active('world/items*') }}">All Items</a></div>
        <div class="sidebar-item"><a href="{{ url('world/currencies') }}" class="{{ set_active('world/currencies*') }}">Currencies</a></div>
        <div class="sidebar-item"><a href="{{ url('world/recipes') }}" class="{{ set_active('world/recipes*') }}">Recipes</a></div>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">World Lore</div>
        <div class="sidebar-item"><a href="{{ url('world/info') }}" class="{{ set_active('world/info') }}">History</a></div>
        @if (Settings::get('WE_glossary'))
            <div class="sidebar-item"><a href="{{ url('world/glossary') }}" class="{{ set_active('world/glossary') }}">Glossary</a></div>
        @endif
        <div class="sidebar-item"><a href="{{ url('world/locations') }}" class="{{ set_active('world/location*') }}">Locations</a></div>
        <div class="sidebar-item"><a href="{{ url('world/faunas') }}" class="{{ set_active('world/fauna*') }}">Fauna</a></div>
        <div class="sidebar-item"><a href="{{ url('world/floras') }}" class="{{ set_active('world/flora*') }}">Flora</a></div>
        <div class="sidebar-item"><a href="{{ url('world/events') }}" class="{{ set_active('world/event*') }}">Events</a></div>
        <div class="sidebar-item"><a href="{{ url('world/figures') }}" class="{{ set_active('world/figure*') }}">Figures</a></div>
        <div class="sidebar-item"><a href="{{ url('world/factions') }}" class="{{ set_active('world/faction*') }}">Factions</a></div>
        <div class="sidebar-item"><a href="{{ url('world/concepts') }}" class="{{ set_active('world/concept*') }}">Concepts</a></div>
    </li>
</ul>
