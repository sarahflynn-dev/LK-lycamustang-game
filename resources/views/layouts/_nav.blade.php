<nav class="navbar navbar-expand-lg navbar-dark site-shell" id="headerNav">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ url('/') }}" aria-label="{{ config('lorekeeper.settings.site_name', 'Lorekeeper') }}">
            <i class="fas fa-leaf"></i><span class="navbar-wordmark" aria-hidden="true">Lyca Mustang</span>
        </a>
        {{-- Game time, in New York time (EST, or EDT in summer). site.js keeps it current. --}}
        @php $navNow = Carbon\Carbon::now('America/New_York'); @endphp
        <time class="nav-clock" datetime="{{ $navNow->toIso8601String() }}" title="Game time (New York)">{{ $navNow->format('M j, g:i A T') }}</time>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <!-- Left Side Of Navbar -->
            <ul class="navbar-nav mr-auto">
                <li class="nav-item">
                    <a class="nav-link" href="{{ url('/') }}"><i class="hgi hgi-stroke hgi-rounded hgi-home-07"></i>Home</a>
                </li>
                @if (Auth::check())
                    <li class="nav-item dropdown">
                        <a id="queueDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                            <i class="hgi hgi-stroke hgi-rounded hgi-discover-circle"></i>Activity
                        </a>
                        <div class="dropdown-menu" aria-labelledby="queueDropdown">
                            <a class="dropdown-item" href="{{ url('patrols') }}">
                                <i class="fas fa-route"></i>Trail Patrols
                            </a>
                            <a class="dropdown-item" href="{{ url('sightings') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-binoculars"></i>Sightings
                            </a>
                            <a class="dropdown-item" href="{{ url('missions/missions') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-milestone"></i>Missions
                            </a>
                            <a class="dropdown-item" href="{{ url('shops') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-store-01"></i>Stores
                            </a>
                            <a class="dropdown-item" href="{{ url(__('dailies.dailies')) }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-gift"></i>{{ ucfirst(__('dailies.dailies')) }}
                            </a>

                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="{{ url('raffles') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-dices"></i>Raffles
                            </a>
                            <a class="dropdown-item" href="{{ url('sales') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-discount-01"></i>Sales
                            </a>
                        </div>
                    </li>
                @endif
                <li class="nav-item dropdown">
                    <a id="browseDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                        <i class="hgi hgi-stroke hgi-rounded hgi-search-01"></i>Index
                    </a>
                    <div class="dropdown-menu" aria-labelledby="browseDropdown">
                        <a class="dropdown-item" href="{{ url('users') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-user"></i>Users
                        </a>
                        <a class="dropdown-item" href="{{ url('masterlist') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-horse-head"></i>Mustangs
                        </a>
                        <a class="dropdown-item" href="{{ url('facilities') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-barns"></i>Facilities
                        </a>
                        <a class="dropdown-item" href="{{ url('genos') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-dna-01"></i>Genos
                        </a>
                        <a class="dropdown-item" href="{{ url('handlers') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-muslim"></i>Handlers
                        </a>
                    </div>
                </li>
                <li class="nav-item dropdown">
                    <a id="loreDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                        <i class="hgi hgi-stroke hgi-rounded hgi-book-03"></i>Fieldguide
                    </a>
                    <div class="dropdown-menu" aria-labelledby="loreDropdown">
                        <a class="dropdown-item" href="{{ url('/info/breed') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-horse"></i>Breed Guide
                        </a>
                        <a class="dropdown-item" href="{{ url('/world/genetics') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-swatch"></i>Colors & Genetics
                        </a>
                        <a class="dropdown-item" href="{{ url('/info/downloads') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-download-04"></i>Downloads
                        </a>
                        <a class="dropdown-item" href="{{ url('/info/facilities') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-barns"></i>Herds & Facilities
                        </a>
                        <a class="dropdown-item" href="{{ url('/info/sightings') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-camper"></i>Sightings & Missions
                        </a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="{{ url('imports') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-horse-head"></i>Import Orders
                        </a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="{{ url('world') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-global-search"></i>Encyclopedia
                        </a>
                        <a class="dropdown-item" href="{{ url('world/info') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-map"></i>World Lore
                        </a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="{{ url('/world/traits') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-paragraph-bullets-point-01"></i>Traits
                        </a>
                        <a class="dropdown-item" href="{{ url('world') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-grid2x2-plus"></i>Items
                        </a>
                        <a class="dropdown-item" href="{{ url('/world/item-categories?name=Equipment') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-horse-saddle"></i>Equipment
                        </a>
                        <a class="dropdown-item" href="{{ url('world/recipes') }}">
                            <i class="hgi hgi-stroke hgi-rounded hgi-cook-book"></i>Recipes
                        </a>
                    </div>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="{{ url('story') }}">
                        <i class="fas fa-book-open mr-1"></i>Story Mode
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ url('gallery') }}">
                        <x-hugeicon name="images" />Gallery
                    </a>
                </li>
            </ul>


            <!-- Right Side Of Navbar -->
            <ul class="navbar-nav ml-auto">
                {{-- The bell only shows while there's an unread news post --}}
                @if (Auth::check() && Auth::user()->is_news_unread && config('lorekeeper.extensions.navbar_news_notif'))
                    <li class="nav-item">
                        <a class="nav-link" href="{{ url('news') }}" title="Unread news" aria-label="Unread news"><i class="fa-solid fa-bell fa-shake" aria-hidden="true"></i></a>
                    </li>
                @endif
                {{-- The tag only shows while there's an unread sale --}}
                @if (Auth::check() && Auth::user()->is_sales_unread && config('lorekeeper.extensions.navbar_news_notif'))
                    <li class="nav-item">
                        <a class="nav-link" href="{{ url('sales') }}" title="Unread sales" aria-label="Unread sales"><i class="fa-solid fa-tag fa-shake" aria-hidden="true"></i></a>
                    </li>
                @endif
                <!-- Authentication Links -->
                @guest
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                    </li>
                    @if (Route::has('register'))
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                        </li>
                    @endif
                @else
                    @if (Auth::user()->isStaff)
                        <li class="nav-item">
                            <a class="nav-link" href="{{ url('admin') }}"><i class="fas fa-crown"></i></a>
                        </li>
                    @endif
                    @if (Auth::user()->notifications_unread)
                        <li class="nav-item">
                            <a class="nav-link btn btn-secondary btn-sm" href="{{ url('notifications') }}"><span class="fas fa-envelope"></span> {{ Auth::user()->notifications_unread }}</a>
                        </li>
                    @endif

                    <li class="nav-item dropdown">
                        <a id="submitDropdown" class="nav-link dropdown-toggle" href="#" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                            Submit
                        </a>

                        <div class="dropdown-menu" aria-labelledby="submitDropdown">
                            <a class="dropdown-item" href="{{ url('submissions/new') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-book-up-2"></i>Submit Mission
                            </a>
                            <a class="dropdown-item" href="{{ url('claims/new') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-upload-01"></i>Submit Claim
                            </a>
                            <a class="dropdown-item" href="{{ url('sightings') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-binoculars"></i>Submit Sighting
                            </a>
                            <a class="dropdown-item" href="{{ url('gallery') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-image-upload"></i>Submit Art
                            </a>
                            <a class="dropdown-item" href="{{ url('imports/new') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-dna-01"></i>Submit Geno
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="{{ url('reports/new') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-file-text"></i>Submit Report
                            </a>
                        </div>
                    </li>

                    <li class="nav-item dropdown">
                        <a id="userDropdown" class="nav-link dropdown-toggle" href="{{ Auth::user()->url }}" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                            <span class="nav-username" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}</span> <span class="caret"></span>
                        </a>

                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown">
                            <a class="dropdown-item" href="{{ Auth::user()->url }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-profile-02"></i>Profile
                            </a>
                            <a class="dropdown-item" href="{{ url('notifications') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-mail-01"></i>Notifications
                            </a>
                            <a class="dropdown-item" href="{{ url('account/bookmarks') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-bookmark-01"></i>Bookmarks
                            </a>
                            <a class="dropdown-item" href="{{ url('account/settings') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-settings-02"></i>Settings
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="{{ url('mustangs') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-horse-head"></i>{{ Auth::user()->isWildHerd ? 'My Herd' : 'My Facility' }}
                            </a>
                            <a class="dropdown-item" href="{{ url('mustangs/genos') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-dna-01"></i>Genos
                            </a>
                            <a class="dropdown-item" href="{{ url('characters') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-users-round"></i>Characters
                            </a>
                            <a class="dropdown-item" href="{{ url('designs') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-swatch"></i>Designs
                            </a>
                            <a class="dropdown-item" href="{{ url('inventory') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-briefcase-business"></i>Inventory
                            </a>
                            <a class="dropdown-item" href="{{ url('crafting') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-anvil"></i>Crafting
                            </a>
                            <a class="dropdown-item" href="{{ url('bank') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-wallet-01"></i>Wallet
                            </a>
                            <a class="dropdown-item" href="{{ url(__('showcase.showcases')) }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-cabinet-01"></i>My {{ ucfirst(__('showcase.showcases')) }}
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="{{ url('mustangs/genos/studio') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-test-tube-01"></i>Geno Studio
                            </a>
                            <a class="dropdown-item" href="{{ url('character-creator') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-paint-board"></i>Character Creator
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="{{ url('claims') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-download-01"></i>Claims
                            </a>
                            <a class="dropdown-item" href="{{ url('mustangs/transfers/incoming') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-move-right"></i>Transfers
                            </a>
                            <a class="dropdown-item" href="{{ url('trades/open') }}">
                                <i class="hgi hgi-stroke hgi-rounded hgi-arrow-reload-horizontal"></i>Trades
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="{{ route('logout') }}" onclick="event.preventDefault();
                                                document.getElementById('logout-form').submit();">
                                {{ __('Logout') }}
                            </a>

                            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                @csrf
                            </form>
                        </div>
                    </li>
                @endguest
            </ul>
        </div>
    </div>
</nav>
