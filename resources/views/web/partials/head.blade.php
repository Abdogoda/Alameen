<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">

<!-- Theme & Appearance Initialization (Zero Flash & Immediate Canvas Theme) -->
<script>
    (function () {
        try {
            var root = document.documentElement;
            
            // 1. Theme
            var stored = localStorage.getItem('alameen_theme') || localStorage.getItem('flux.appearance') || 'light';
            var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            var isDark = stored === 'dark' || (stored === 'system' && prefersDark);
            if (isDark) {
                root.classList.add('dark');
                root.style.backgroundColor = '#0B1120';
                root.style.colorScheme = 'dark';
            } else {
                root.classList.remove('dark');
                root.style.backgroundColor = '#FAFCFF';
                root.style.colorScheme = 'light';
            }
            root.setAttribute('data-theme', stored);

            // 2. Font Size Scale (normal, medium, large)
            var storedFontSize = localStorage.getItem('alameen_font_size') || 'normal';
            root.setAttribute('data-font-size', storedFontSize);

            // 3. Motion & Animation Mode (full, reduced)
            var storedMotion = localStorage.getItem('alameen_motion') || 'full';
            root.setAttribute('data-motion', storedMotion);

            // 4. Sound Wave Loader State
            var loaderEnabled = localStorage.getItem('alameen_loader_enabled') !== 'false';
            root.setAttribute('data-loader-enabled', loaderEnabled ? 'true' : 'false');

            // 5. Scroll Progress Bar State
            var scrollEnabled = localStorage.getItem('alameen_scroll_progress') !== 'false';
            root.setAttribute('data-scroll-progress-enabled', scrollEnabled ? 'true' : 'false');

            // 6. Sidebar Collapsed Preference
            if (localStorage.getItem('student_sidebar_collapsed') === 'true' && window.innerWidth >= 1024) {
                root.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    })();
</script>
<style>
    /* Strict early concealment for Alpine components and mobile drawers on initial paint/refresh */
    [x-cloak] {
        display: none !important;
    }
    .marketing-sidebar-drawer[style*="display: none"],
    .marketing-sidebar-drawer.hidden,
    .marketing-drawer-overlay[style*="display: none"],
    .marketing-drawer-overlay.hidden {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }
    html.dark, html.dark body {
        background-color: #0B1120 !important;
        color-scheme: dark;
    }
    html[data-loader-enabled="false"] #alameen-loader {
        display: none !important;
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }
    /* Scroll is strictly disabled ONLY when loader is active or when mobile sidebar is open */
    body.alameen-loader-active,
    body.overflow-hidden {
        overflow: hidden !important;
    }
    #alameen-loader {
        position: fixed !important;
        inset: 0 !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        height: 100dvh !important;
        z-index: 999999 !important;
        overflow: hidden !important;
        overscroll-behavior: none !important;
        touch-action: none !important;
        background: radial-gradient(circle at center, #FFFFFF 0%, #FAFCFF 60%, #EAF1FB 100%);
        display: none;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1),
                    visibility 0.3s cubic-bezier(0.16, 1, 0.3, 1),
                    transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        will-change: opacity, transform;
    }
    #alameen-loader.loader-hidden {
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
        transform: scale(1.02) !important;
    }
    #alameen-loader.loader-active,
    body.alameen-loader-active #alameen-loader {
        opacity: 1 !important;
        visibility: visible !important;
        pointer-events: auto !important;
        transform: scale(1) !important;
        display: flex !important;
    }
    html.dark #alameen-loader,
    [data-theme="dark"] #alameen-loader {
        background: radial-gradient(circle at center, #0F172A 0%, #0B1120 70%, #060913 100%) !important;
    }
    html.dark .alameen-loader-logo-capsule,
    [data-theme="dark"] .alameen-loader-logo-capsule {
        background: #0F172A !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
        box-shadow: 0 16px 36px -6px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(255, 255, 255, 0.1) !important;
    }
    /* Instant Zero-Flash Logo Theme Switching */
    html.dark .logo-theme-light, [data-theme="dark"] .logo-theme-light { display: none !important; }
    html.dark .logo-theme-dark, [data-theme="dark"] .logo-theme-dark { display: block !important; }
    html:not(.dark) .logo-theme-light, [data-theme="light"] .logo-theme-light { display: block !important; }
    html:not(.dark) .logo-theme-dark, [data-theme="light"] .logo-theme-dark { display: none !important; }
    html.dark .alameen-voice-wave,
    [data-theme="dark"] .alameen-voice-wave {
        border-color: rgba(96, 165, 250, 0.25) !important;
    }
    html.dark .alameen-voice-wave:nth-child(1),
    [data-theme="dark"] .alameen-voice-wave:nth-child(1) {
        border-color: rgba(96, 165, 250, 0.45) !important;
    }
    html.dark .alameen-voice-wave:nth-child(2),
    [data-theme="dark"] .alameen-voice-wave:nth-child(2) {
        border-color: rgba(59, 130, 246, 0.3) !important;
    }
    html.dark .alameen-voice-wave:nth-child(3),
    [data-theme="dark"] .alameen-voice-wave:nth-child(3) {
        border-color: rgba(30, 58, 138, 0.4) !important;
    }
    html.dark .alameen-loader-title,
    [data-theme="dark"] .alameen-loader-title {
        color: #F8FAFC !important;
    }
    html.dark .alameen-loader-subtitle,
    [data-theme="dark"] .alameen-loader-subtitle {
        background: linear-gradient(90deg, #93C5FD 0%, #60A5FA 50%, #34D399 100%) !important;
        -webkit-background-clip: text !important;
        -webkit-text-fill-color: transparent !important;
    }
    html.dark .alameen-loader-track,
    [data-theme="dark"] .alameen-loader-track {
        background: rgba(38, 53, 77, 0.8) !important;
    }
    html.dark .alameen-loader-indicator,
    [data-theme="dark"] .alameen-loader-indicator {
        background: linear-gradient(90deg, #3B82F6 0%, #10B77F 100%) !important;
    }
    html.dark .alameen-eq-bar,
    [data-theme="dark"] .alameen-eq-bar {
        background: linear-gradient(180deg, #60A5FA 0%, #34D399 100%) !important;
    }
</style>

@include('partials.seo', [
    'title' => $title ?? null,
    'description' => $description ?? null,
    'keywords' => $keywords ?? null,
    'image' => $image ?? null,
    'type' => $type ?? null,
    'canonical' => $canonical ?? null,
    'robots' => $robots ?? null,
    'course' => $course ?? null,
])

<!-- Favicons & App Icons -->
<link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=2">
<link rel="shortcut icon" href="/favicon.ico?v=2">
<link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Baloo+Bhaijaan+2:wght@500;600;700;800&family=Cairo:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/src/css/tokens.css">
<link rel="stylesheet" href="/src/css/animations.css">

<!-- Hero Media Instant Performance Preload (Fast Loading & Zero Buffer) -->
<link rel="preload" as="image" href="/assets/images/alameen-images/7.jpeg">
<link rel="preload" as="image" href="/assets/images/alameen-images/8.jpeg">

@fonts

@unless (request()->is('admin', 'admin/*'))
    @include('partials.anti-inspect')
@endunless
@include('partials.firebase-config')
@php
    $themeSettings = app(\App\Services\Cms\SettingsService::class);
    $themePrimary = $themeSettings->getThemePrimaryColor();
    $themeSecondary = $themeSettings->getThemeSecondaryColor();
    $themeAccent = $themeSettings->getThemeAccentColor();
    $themeGold = $themeSettings->getThemeGoldColor();
    $themeFooterBg = $themeSettings->getThemeFooterBg();
@endphp
<style>
    :root {
        --color-primary: {{ $themePrimary }};
        --color-secondary: {{ $themeSecondary }};
        --color-accent: {{ $themeAccent }};
        --color-gold: {{ $themeGold }};
        --color-footer-bg: {{ $themeFooterBg }};
    }
</style>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance

