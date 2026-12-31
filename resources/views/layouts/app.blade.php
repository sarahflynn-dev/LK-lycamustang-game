<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <?php
    header('Permissions-Policy: interest-cohort=()');
    ?>

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Favicon -->
    <link rel="icon" href="{{ asset('favicon.ico?v=' . filemtime(public_path('favicon.ico'))) }}" sizes="16x16 32x32 48x48">
    <link rel="icon" type="image/png" sizes="165x165" href="{{ asset('images/favicon.png?v=' . filemtime(public_path('images/favicon.png'))) }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon.png?v=' . filemtime(public_path('images/favicon.png'))) }}">
    @if (config('lorekeeper.extensions.use_recaptcha'))
        <!-- ReCaptcha v3 -->
        {!! RecaptchaV3::initJs() !!}
    @endif

    <title>{{ config('lorekeeper.settings.site_name', 'Lorekeeper') }}{!! View::hasSection('title') ? ' - ' . trim(View::getSection('title')) : '' !!}</title>

    <!-- Primary Meta Tags -->
    <meta name="title" content="{{ config('lorekeeper.settings.site_name', 'Lorekeeper') }}{!! View::hasSection('title') ? ' - ' . trim(View::getSection('title')) : '' !!}">
    <meta name="description" content="{!! View::hasSection('meta-desc') ? trim(strip_tags(View::getSection('meta-desc'))) : config('lorekeeper.settings.site_desc', 'A Lorekeeper ARPG') !!}">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ config('app.url', 'http://localhost') }}">
    <meta property="og:image" content="{{ View::hasSection('meta-img') ? View::getSection('meta-img') : asset('images/meta-image.png') }}">
    <meta property="og:title" content="{{ config('lorekeeper.settings.site_name', 'Lorekeeper') }}{!! View::hasSection('title') ? ' - ' . trim(View::getSection('title')) : '' !!}">
    <meta property="og:description" content="{!! View::hasSection('meta-desc') ? trim(strip_tags(View::getSection('meta-desc'))) : config('lorekeeper.settings.site_desc', 'A Lorekeeper ARPG') !!}">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="{{ config('app.url', 'http://localhost') }}">
    <meta property="twitter:image" content="{{ View::hasSection('meta-img') ? View::getSection('meta-img') : asset('images/meta-image.png') }}">
    <meta property="twitter:title" content="{{ config('lorekeeper.settings.site_name', 'Lorekeeper') }}{!! View::hasSection('title') ? ' - ' . trim(View::getSection('title')) : '' !!}">
    <meta property="twitter:description" content="{!! View::hasSection('meta-desc') ? trim(strip_tags(View::getSection('meta-desc'))) : config('lorekeeper.settings.site_desc', 'A Lorekeeper ARPG') !!}">

    <!-- No AI scraping directives -->
    <meta name="robots" content="noai">
    <meta name="robots" content="noimageai">

    <!-- Scripts -->
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/site.js?v=' . filemtime(public_path('js/site.js'))) }}"></script>
    <script src="{{ asset('js/jquery-ui.min.js') }}"></script>
    <script src="{{ asset('js/bootstrap4-toggle.min.js') }}"></script>
    <script src="{{ asset('js/tinymce.min.js') }}"></script>
    <script src="{{ asset('js/jquery.tinymce.min.js') }}"></script>
    <script src="{{ asset('js/lightbox.min.js') }}"></script>
    <script src="{{ asset('js/bootstrap-colorpicker.min.js') }}"></script>
    <script src="{{ asset('js/bs-custom-file-input.min.js') }}"></script>
    <script src="{{ asset('js/selectize.min.js') }}"></script>
    <script src="{{ asset('js/jquery-ui-timepicker-addon.js') }}"></script>
    <script src="{{ asset('js/croppie.min.js') }}"></script>
    <script src="{{ asset('js/image-cropper.js?v=' . filemtime(public_path('js/image-cropper.js'))) }}"></script>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.gstatic.com">

    <!-- Styles -->
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    <link href="{{ asset('css/lorekeeper.css?v=' . filemtime(public_path('css/lorekeeper.css'))) }}" rel="stylesheet">

    {{-- Font Awesome --}}
    <link href="{{ asset('css/all.min.css') }}?v=7" rel="stylesheet">

    {{-- Hugeicons font, for tags like <i class="hgi hgi-stroke hgi-images"></i>. Loads in the background so pages never wait on their server. --}}
    <link href="https://use.hugeicons.com/font/icons.css" rel="stylesheet" media="print" onload="this.onload=null;this.media='all'">

    {{-- jQuery UI --}}
    <link href="{{ asset('css/jquery-ui.min.css') }}" rel="stylesheet">

    {{-- Bootstrap Toggle --}}
    <link href="{{ asset('css/bootstrap4-toggle.min.css') }}" rel="stylesheet">


    <link href="{{ asset('css/lightbox.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/bootstrap-colorpicker.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/jquery-ui-timepicker-addon.css') }}" rel="stylesheet">
    <link href="{{ asset('css/croppie.css') }}" rel="stylesheet">
    <link href="{{ asset('css/selectize.bootstrap4.css') }}" rel="stylesheet">

    {{-- Lyca Mustang theme. Kept apart from custom.css, which the admin panel's Site CSS upload replaces. --}}
    <link href="{{ asset('css/lycawilds.css?v=' . filemtime(public_path('css/lycawilds.css'))) }}" rel="stylesheet">

    @if (Request::is('story', 'story/*', 'admin/story/*'))
        <link href="{{ asset('css/story.css?v=' . filemtime(public_path('css/story.css'))) }}" rel="stylesheet">
    @endif

    @if (file_exists(public_path() . '/css/custom.css'))
        <link href="{{ asset('css/custom.css') . '?v=' . filemtime(public_path('css/custom.css')) }}" rel="stylesheet">
    @endif

    @include('feed::links')
</head>

@php
    $siteBackground = App\Models\SiteBackground::current();
@endphp

<body class="{{ $siteBackground->isActive ? 'has-background' : '' }} @yield('body-class')">
    @if ($siteBackground->isActive)
        <div class="site-background {{ $siteBackground->is_fixed ? 'is-fixed' : '' }}" style="{{ $siteBackground->css }}"></div>
    @endif
    <div id="app">
        @include('layouts._nav')
        @include('layouts._site_status')

        {{-- A page's banner header (Home): full width above the page when there's no sidebar --}}
        @if (!View::hasSection('sidebar'))
            @yield('banner')
        @endif

        {{-- With a sidebar, the page runs the full width: the sidebar flush down the left, the page beside it --}}
        <main class="container-fluid {{ View::hasSection('sidebar') ? 'site-flush' : 'site-shell' }}">
            @if (View::hasSection('sidebar'))
                <div class="site-mobile-header"><a href="#" class="btn btn-sm btn-primary" id="mobileMenuButton">Menu <i class="fas fa-caret-down ml-1"></i></a></div>
            @endif
            <div class="row">

                @if (View::hasSection('sidebar'))
                    <div class="sidebar col-lg-3" id="sidebar">
                        @yield('sidebar')
                    </div>
                @endif
                <div class="main-content {{ View::hasSection('sidebar') ? 'col-lg-9' : 'col-12' }}">
                    {{-- A banner header (Admin Dashboard) spans the page column, beside the sidebar --}}
                    @if (View::hasSection('sidebar'))
                        @yield('banner')
                    @endif
                    <div class="main-content-body">
                        @if (Settings::get('is_maintenance_mode'))
                            <div class="alert alert-secondary">
                                The site is currently in maintenance mode!
                                @if (!Auth::check() || !Auth::user()->hasPower('maintenance_access'))
                                    You can browse public content, but cannot make any submissions.
                                @endif
                            </div>
                        @endif
                        @if (Auth::check() && !config('lorekeeper.extensions.navbar_news_notif'))
                            @if (Auth::user()->is_news_unread)
                                <div class="alert alert-info"><a href="{{ url('news') }}">There is a new news post!</a></div>
                            @endif
                            @if (Auth::user()->is_sales_unread)
                                <div class="alert alert-info"><a href="{{ url('sales') }}">There is a new sales post!</a></div>
                            @endif
                        @endif
                        @include('flash::message')
                        @yield('content')
                    </div>
                </div>
            </div>

        </main>

        <footer class="site-footer site-shell" id="footer">
            @include('layouts._footer')
        </footer>


        <div class="modal fade" id="modal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <span class="modal-title h5 mb-0"></span>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                    </div>
                </div>
            </div>
        </div>

        @yield('scripts')
        @include('layouts._pagination_js')
        <script>
            $(document).on('focusin', function(e) {
                if ($(e.target).closest(".tox-tinymce, .tox-tinymce-aux, .moxman-window, .tam-assetmanager-root").length) {
                    e.stopImmediatePropagation();
                }
            });

            $(function() {
                $('[data-toggle="tooltip"]').tooltip({
                    html: true
                });
                $('.cp').colorpicker();
                tinymce.init({
                    selector: '.wysiwyg',
                    height: 500,
                    menubar: false,
                    convert_urls: false,
                    plugins: [
                        'advlist autolink lists link image charmap print preview anchor',
                        'searchreplace visualblocks code fullscreen spoiler',
                        'insertdatetime media table paste code help wordcount'
                    ],
                    toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image | spoiler-add spoiler-remove | removeformat | code',
                    content_css: [
                        '{{ asset('css/app.css') }}',
                        '{{ asset('css/lorekeeper.css') }}',
                        '{{ asset('css/all.min.css') }}?v=7', // fontawesome
                        '{{ asset('css/lycawilds.css') }}',
                    ],
                    spoiler_caption: 'Toggle Spoiler',
                    extended_valid_elements: '#i[class],#em[class]', // # <- sets autopadding with &nbsp;
                    target_list: false
                });
                bsCustomFileInput.init();
                var $mobileMenuButton = $('#mobileMenuButton');
                var $sidebar = $('#sidebar');
                $('#mobileMenuButton').on('click', function(e) {
                    e.preventDefault();
                    $sidebar.toggleClass('active');
                });

                $('.inventory-log-stack').on('click', function(e) {
                    e.preventDefault();
                    loadModal("{{ url('items') }}/" + $(this).data('id') + "?read_only=1", $(this).data('name'));
                });

                $('.spoiler-text').hide();
                $('.spoiler-toggle').click(function() {
                    $(this).next().toggle();
                });
            });
        </script>
    </div>
</body>

</html>
