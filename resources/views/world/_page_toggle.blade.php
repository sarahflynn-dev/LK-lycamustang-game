{{-- The switch between one long page and separate pages. Only shown if there's more than one page of entries.
     Needs $entries, and $perPage if it isn't 20. --}}
@if ($entries->total() > ($perPage ?? 20))
    @php $isPaged = App\Helpers\PageToggle::isOn(); @endphp
    <div class="page-toggle">
        <a href="{{ App\Helpers\PageToggle::url() }}" role="switch" aria-checked="{{ $isPaged ? 'true' : 'false' }}" rel="nofollow">
            <span class="page-toggle-track" aria-hidden="true"></span>Separate pages
        </a>
    </div>
@endif
