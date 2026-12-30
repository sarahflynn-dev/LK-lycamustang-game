<ul>
    <li class="sidebar-header"><a href="{{ url('world') }}" class="card-link"><i class="fa-solid fa-book-open fa-fw" aria-hidden="true"></i>Encyclopedia</a></li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Mustangs</div>
        <div class="sidebar-item"><a href="{{ url('world/genetics') }}" class="{{ set_active('world/genetics*') }}"><i class="fa-solid fa-dna fa-fw" aria-hidden="true"></i>Genetics</a></div>
        <div class="sidebar-item"><a href="{{ url('world/traits') }}?name=&species_id=none&subtype_id=none&rarity_id=none&feature_category_id=1&sort=category" class="{{ request('feature_category_id') == 1 ? set_active('world/traits') : '' }}"><i class="fa-solid fa-palette fa-fw" aria-hidden="true"></i>Coat Colors</a></div>
        <div class="sidebar-item"><a href="{{ url('world/species') }}" class="{{ set_active('world/species*') }}"><i class="fa-solid fa-medal fa-fw" aria-hidden="true"></i>Breed(s)</a></div>
        <div class="sidebar-item"><a href="{{ url('world/subtypes') }}" class="{{ set_active('world/subtypes*') }}"><i class="fas fa-horse fa-fw" aria-hidden="true"></i>Builds</a></div>
        <div class="sidebar-item"><a href="{{ url('world/rarities') }}" class="{{ set_active('world/rarities*') }}"><i class="fa-solid fa-gem fa-fw" aria-hidden="true"></i>Rarities</a></div>
        <div class="sidebar-item"><a href="{{ url('world/trait-categories') }}" class="{{ set_active('world/trait-categories*') }}"><i class="fa-solid fa-layer-group fa-fw" aria-hidden="true"></i>Trait Categories</a></div>
        <div class="sidebar-item"><a href="{{ url('world/traits') }}" class="{{ request('feature_category_id') == 1 ? '' : set_active('world/traits*') }}"><i class="fa-solid fa-list-ul fa-fw" aria-hidden="true"></i>All Traits</a></div>
        {{-- Hidden: <div class="sidebar-item"><a href="{{ url('world/mustang-categories') }}" class="{{ set_active('world/mustang-categories*') }}"><i class="fa-solid fa-horse-head fa-fw" aria-hidden="true"></i>Mustang Categories</a></div> --}}
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">Items</div>
        <div class="sidebar-item"><a href="{{ url('world/item-categories') }}" class="{{ set_active('world/item-categories*') }}"><i class="fa-solid fa-boxes-stacked fa-fw" aria-hidden="true"></i>Item Categories</a></div>
        <div class="sidebar-item"><a href="{{ url('world/items') }}" class="{{ set_active('world/items*') }}"><i class="fa-solid fa-box-open fa-fw" aria-hidden="true"></i>All Items</a></div>
        <div class="sidebar-item"><a href="{{ url('world/currencies') }}" class="{{ set_active('world/currencies*') }}"><i class="fa-solid fa-coins fa-fw" aria-hidden="true"></i>Currencies</a></div>
        <div class="sidebar-item"><a href="{{ url('world/recipes') }}" class="{{ set_active('world/recipes*') }}"><i class="fa-solid fa-utensils fa-fw" aria-hidden="true"></i>Recipes</a></div>
    </li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">World Lore</div>
        <div class="sidebar-item"><a href="{{ url('world/info') }}" class="{{ set_active('world/info') }}"><i class="fa-solid fa-landmark fa-fw" aria-hidden="true"></i>History</a></div>
        @if (Settings::get('WE_glossary'))
            <div class="sidebar-item"><a href="{{ url('world/glossary') }}" class="{{ set_active('world/glossary') }}"><i class="fa-solid fa-spell-check fa-fw" aria-hidden="true"></i>Glossary</a></div>
        @endif
        <div class="sidebar-item"><a href="{{ url('world/locations') }}" class="{{ set_active('world/location*') }}"><i class="fa-solid fa-map-location-dot fa-fw" aria-hidden="true"></i>Locations</a></div>
        <div class="sidebar-item"><a href="{{ url('world/faunas') }}" class="{{ set_active('world/fauna*') }}"><i class="fa-solid fa-paw fa-fw" aria-hidden="true"></i>Fauna</a></div>
        <div class="sidebar-item"><a href="{{ url('world/floras') }}" class="{{ set_active('world/flora*') }}"><i class="fa-solid fa-leaf fa-fw" aria-hidden="true"></i>Flora</a></div>
        <div class="sidebar-item"><a href="{{ url('world/events') }}" class="{{ set_active('world/event*') }}"><i class="fa-solid fa-calendar-days fa-fw" aria-hidden="true"></i>Events</a></div>
        <div class="sidebar-item"><a href="{{ url('world/figures') }}" class="{{ set_active('world/figure*') }}"><i class="fa-solid fa-user fa-fw" aria-hidden="true"></i>Figures</a></div>
        <div class="sidebar-item"><a href="{{ url('world/factions') }}" class="{{ set_active('world/faction*') }}"><i class="fa-solid fa-flag fa-fw" aria-hidden="true"></i>Factions</a></div>
        <div class="sidebar-item"><a href="{{ url('world/concepts') }}" class="{{ set_active('world/concept*') }}"><i class="fa-solid fa-lightbulb fa-fw" aria-hidden="true"></i>Concepts</a></div>
    </li>
</ul>
