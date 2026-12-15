<div class="footer-panel">
    <div class="row">
        <div class="col-lg-4 mb-4">
            <img src="{{ asset('images/lycalogo.svg') }}" class="footer-logo" alt="Lyca Mustang HARPG">
            <p class="mb-0">
                <strong>The Lyca Mustang HARPG is an art role-playing game based on a fictional equine
                    breed.</strong><br>
                Any association to existing breeds, locations, or ARPGs are not intended.<br>
                STUDIO Z Creative Works LLC<br>
                <a
                    href="mailto:{{ env('CONTACT_ADDRESS', 'support@lycawilds.com') }}">{{ env('CONTACT_ADDRESS', 'support@lycawilds.com') }}</a>
            </p>
        </div>

        <div class="col-lg-4 mb-4">
            <div class="footer-links">
                <h5>Links</h5>
                <hr>

                <ul>
                    <li><a href="{{ url('news') }}">News</a></li>
                    <li><a href="{{ url('sales') }}">Sales</a></li>

                </ul>
                <hr>
                <ul>

                    <li><a href="{{ url('info/the-breed') }}">About The Breed</a></li>
                    <li><a href="{{ url('info/catching-mustangs') }}">Catching Mustangs</a></li>
                    <li><a href="{{ url('info/breeding') }}">How To Breed</a></li>
                    <li><a href="{{ url('info/selling') }}">Selling, Stores, Missions</a></li>
                    <li><a href="{{ url('info/facilities') }}">Facilities & Missions</a></li>
                    <li><a href="{{ url('info/storyline-guide') }}">Guide to Story Mode</a> </li>
                </ul>

            </div>
        </div>

        <div class="col-lg-4 mb-4">
            <div class="footer-links">
                <h5>About</h5>
                <hr>
                <ul class="footer-site-links">
                    <li><a href="{{ url('info/getting-started') }}">Getting Started</a></li>
                    <li><a href="{{ url('info/art-guidelines') }}">Art Guidelines</a></li>
                    <li><a href="{{ url('info/xp-guide') }}">XP Guide</a></li>
                    <hr>
                    <li><a href="{{ url('info/about') }}">About</a></li>
                    <li><a href="{{ url('info/terms') }}">Terms &amp; Conditions</a></li>
                    <li><a href="{{ url('info/privacy') }}">Privacy Policy</a></li>
                    <li><a href="{{ url('info/faq') }}">FAQ</a></li>
                    <li><a href="{{ url('credits') }}">Credits</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="copyright">
        &copy; {{ Carbon\Carbon::now()->year }} {{ config('lorekeeper.settings.site_name', 'Lorekeeper') }} &middot;
        Built on <a href="https://github.com/lk-arpg/lorekeeper">Lorekeeper</a>
        v{{ config('lorekeeper.settings.version') }}
    </div>
</div>

@if (config('lorekeeper.extensions.scroll_to_top'))
@include('widgets/_scroll_to_top')
@endif
