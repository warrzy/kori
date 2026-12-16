<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f766e">
        @unless (app()->isProduction())
            <meta name="robots" content="noindex, nofollow">
        @endunless
        <title inertia>{{ $documentSeo['title'] ?? config('app.name', 'KORI CAISSE') }}</title>
        @isset($documentSeo)
            @if (! empty($documentSeo['description']))
                <meta name="description" content="{{ $documentSeo['description'] }}">
            @endif
            @if (! empty($documentSeo['noindex']))
                <meta name="robots" content="noindex, nofollow">
            @elseif (app()->isProduction())
                <meta name="robots" content="index, follow">
            @endif
            @if (! empty($documentSeo['canonical']))
                <link rel="canonical" href="{{ $documentSeo['canonical'] }}">
                <meta property="og:url" content="{{ $documentSeo['canonical'] }}">
            @endif
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="KORI CAISSE">
            <meta property="og:locale" content="fr_FR">
            <meta property="og:title" content="{{ $documentSeo['title'] ?? 'KORI CAISSE' }}">
            @if (! empty($documentSeo['description']))
                <meta property="og:description" content="{{ $documentSeo['description'] }}">
                <meta name="twitter:description" content="{{ $documentSeo['description'] }}">
            @endif
            @if (! empty($documentSeo['og_image']))
                <meta property="og:image" content="{{ $documentSeo['og_image'] }}">
            @endif
            <meta name="twitter:card" content="summary">
            <meta name="twitter:title" content="{{ $documentSeo['title'] ?? 'KORI CAISSE' }}">
            @if (! empty($documentSeo['json_ld']))
                {{-- JSON_HEX_TAG évite une sortie de </script> depuis une description CMS --}}
                <script type="application/ld+json">{!! json_encode($documentSeo['json_ld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) !!}</script>
            @endif
        @endisset
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="KORI CAISSE">
        @routes
        @vite(['resources/js/app.ts', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="h-full bg-slate-50 font-sans text-slate-900 antialiased">
        @inertia
    </body>
</html>
