<ul>
    <li class="sidebar-header"><a href="{{ url(__('showcase.showcases') . '/' . __('showcase.showcase') . '-index') }}" class="card-link">{{ ucfirst(__('showcase.showcases')) }}</a></li>
    <li class="sidebar-section">
        <div class="sidebar-section-header">{{ ucfirst(__('showcase.showcases')) }}</div>
        <div class="sidebar-item"><a href="{{ url(__('showcase.showcases') . '/' . __('showcase.showcase') . '-index') }}" class="{{ set_active(__('showcase.showcases') . '/' . __('showcase.showcase') . '-index*') }}">All {{ ucfirst(__('showcase.showcases')) }}</a></div>
        @auth
            <div class="sidebar-item"><a href="{{ url(__('showcase.showcases')) }}" class="{{ set_active(__('showcase.showcases')) }}">My {{ ucfirst(__('showcase.showcases')) }}</a></div>
            <div class="sidebar-item"><a href="{{ url('inventory/quickstock-' . __('showcase.showcase')) }}" class="{{ set_active('inventory/quickstock-' . __('showcase.showcase')) }}">Add Items</a></div>
        @endauth
    </li>
    @auth
        @php $sidebarShowcases = Auth::user()->showcases()->orderBy('sort', 'DESC')->get(); @endphp
        @if ($sidebarShowcases->count())
            <li class="sidebar-section">
                <div class="sidebar-section-header">Mine</div>
                @foreach ($sidebarShowcases as $sidebarShowcase)
                    <div class="sidebar-item"><a href="{{ $sidebarShowcase->editUrl }}" class="{{ set_active(__('showcase.showcases') . '/edit/' . $sidebarShowcase->id) }}">{{ $sidebarShowcase->name }}</a></div>
                @endforeach
            </li>
        @endif
    @endauth
</ul>
