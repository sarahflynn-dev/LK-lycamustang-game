<ul>
    <li class="sidebar-header"><a href="{{ url('designs') }}" class="card-link">Design Approvals</a></li>
    @if (isset($request))
        <li class="sidebar-section">
            <div class="sidebar-section-header">Current Request</div>
            <div class="sidebar-item"><a href="{{ $request->url }}" class="{{ set_active('designs/' . $request->id) }}">View</a></div>
            <div class="sidebar-item"><a href="{{ $request->url . '#section-image' }}">{{ $request->isRegistration ? 'Artwork' : 'Image' }}</a></div>
            @unless ($request->isRegistration)
                <div class="sidebar-item"><a href="{{ $request->url . '#section-traits' }}">Traits</a></div>
            @endunless
            <div class="sidebar-item"><a href="{{ $request->url . '#section-addons' }}">Add-ons</a></div>
            <div class="sidebar-item"><a href="{{ $request->url . '#section-comments' }}">Comments</a></div>
        </li>
    @endif
    <li class="sidebar-section">
        <div class="sidebar-section-header">My Requests</div>
        <div class="sidebar-item"><a href="{{ url('designs') }}" class="{{ set_active('designs') }}">Drafts</a></div>
        <div class="sidebar-item"><a href="{{ url('designs/pending') }}" class="{{ set_active('designs/*') }}">Submissions</a></div>
    </li>
</ul>
