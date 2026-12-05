<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<!--<< Header Area >>-->

<head>
    <!-- ========== Meta Tags ========== -->
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="app-url" content="{{ rtrim(url('/'), '/') }}">
    <meta name="author" content="Maarifazone — Wolinet">
    <meta name="application-name" content="{{ site_name() }}">
    <meta name="theme-color" content="#f99f1e">
    <meta name="description" content="{{ $metaDescription ?? site_name() . ' - ' . site_tagline() }}">
    <!-- ======== Page title ============ -->
    <title>{{ (!empty($pageTitle) && $pageTitle !== site_name()) ? $pageTitle . ' | ' . site_name() : site_name() . ' - ' . site_tagline() }}</title>

    @if(!View::hasSection('custom_og'))
        <meta property="og:site_name" content="{{ site_name() }}">
        <meta property="og:title" content="{{ (!empty($pageTitle) && $pageTitle !== site_name()) ? $pageTitle . ' | ' . site_name() : site_name() . ' - ' . site_tagline() }}">
        <meta property="og:description" content="{{ $metaDescription ?? site_name() . ' - ' . site_tagline() }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:type" content="website">
        <meta property="og:image" content="{{ branding_asset(['og_image_path', 'primary_logo_path', 'logos.primary'], 'assets/front/img/logo/maarifazone-logo.png') }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    @stack('meta')

    <!--<< Favicon & App Icons >>-->
    @php($favicon = branding_asset(['favicon_path', 'logos.favicon', 'favicon'], 'assets/front/img/logo/maarifazone-favicon.png'))
    <link rel="icon" type="image/png" href="{{ $favicon }}">
    <link rel="shortcut icon" href="{{ $favicon }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    <!--<< CSS Styles >>-->
    @if(active_theme() && request()->routeIs('home'))
        {!! theme_styles() !!}
        @stack('theme-styles')
    @else
        <link rel="stylesheet" href="{{ asset('assets/front/css/bootstrap.min.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/front/css/all.min.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/front/css/animate.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/front/css/magnific-popup.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/front/css/meanmenu.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/front/css/swiper-bundle.min.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/front/css/nice-select.css') }}">
        <link rel="stylesheet" href="{{ asset('assets/front/css/main.css') }}">
    @endif

    {!! ToastMagic::styles() !!}

    @stack('styles')
    @include('partials.course-card-player-assets')
    @include('partials.dynamic-styles')

    @if($customCss = custom_scripts('custom_css'))
        <style>{!! $customCss !!}</style>
    @endif

    @if($headerScript = custom_scripts('header_script'))
        {!! $headerScript !!}
    @endif
</head>

<body>
    <!-- GT Back To Top Start -->
    <button id="back-top" class="back-to-top show">
        <i class="fa-regular fa-arrow-up"></i>
    </button>

    @if(active_theme() && request()->routeIs('home') && view()->exists("home." . active_theme() . ".partials.header"))
        @include("home." . active_theme() . ".partials.header")
        @include('partials.mobile-nav')
    @else
        @include('partials.mobile-nav')
        @include('partials.header-top')
        @include('partials.header')
    @endif

    @yield('breadcrumb')

    <main>
        @yield('content')
    </main>

    @if(active_theme() && request()->routeIs('home') && view()->exists("home." . active_theme() . ".partials.footer"))
        @include("home." . active_theme() . ".partials.footer")
    @else
        @include('partials.footer')
    @endif

    <!--<< All JS Plugins >>-->
    @if(active_theme() && request()->routeIs('home'))
        {!! theme_scripts() !!}
        @stack('theme-scripts')
    @else
        <script src="{{ asset('assets/front/js/jquery-3.7.1.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/viewport.jquery.js') }}"></script>
        <script src="{{ asset('assets/front/js/bootstrap.bundle.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/jquery.nice-select.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/jquery.waypoints.js') }}"></script>
        <script src="{{ asset('assets/front/js/jquery.counterup.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/swiper-bundle.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/jquery.meanmenu.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/parallaxie.js') }}"></script>
        <script src="{{ asset('assets/front/js/jquery.magnific-popup.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/wow.min.js') }}"></script>
        <script src="{{ asset('assets/front/js/main.js') }}"></script>
        <script src="{{ asset('assets/front/js/sweetalert2@11.js') }}"></script>
    @endif
    {!! ToastMagic::scripts() !!}

    @if($customJs = custom_scripts('custom_js'))
        <script>{!! $customJs !!}</script>
    @endif

    @if($footerScript = custom_scripts('footer_script'))
        {!! $footerScript !!}
    @endif

    @stack('scripts')
    <script src="{{ asset('assets/front/js/course-card-player.js') }}" defer
            data-mz-card-engine="1"
            data-vjs-css="{{ asset('assets/front/css/video-js.css') }}"
            data-vjs-js="{{ asset('assets/front/js/video.min.js') }}"
            data-vhs-js="{{ asset('assets/front/js/videojs-http-streaming.min.js') }}"></script>
</body>

</html>
