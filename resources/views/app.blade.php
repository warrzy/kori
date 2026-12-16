<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f766e">
        {{-- data-inertia = mêmes head-key que MarketingLayout : Inertia remplace au lieu de dupliquer --}}
        @isset($documentSeo)
            @if (! empty($documentSeo['description']))
                <meta data-inertia="description" name="description" content="{{ $documentSeo['description'] }}">
            @endif
            @if (! empty($documentSeo['noindex']) || ! app()->isProduction())
                <meta data-inertia="robots" name="robots" content="noindex, nofollow">
            @else
                <meta data-inertia="robots" name="robots" content="index, follow">
            @endif
            @if (! empty($documentSeo['canonical']))
                <link data-inertia="canonical" rel="canonical" href="{{ $documentSeo['canonical'] }}">
                <meta data-inertia="og:url" property="og:url" content="{{ $documentSeo['canonical'] }}">
            @endif
            <meta data-inertia="og:type" property="og:type" content="website">
            <meta data-inertia="og:site_name" property="og:site_name" content="KORI CAISSE">
            <meta data-inertia="og:locale" property="og:locale" content="fr_FR">
            <meta data-inertia="og:title" property="og:title" content="{{ $documentSeo['title'] ?? 'KORI CAISSE' }}">
            @if (! empty($documentSeo['description']))
                <meta data-inertia="og:description" property="og:description" content="{{ $documentSeo['description'] }}">
                <meta data-inertia="twitter:description" name="twitter:description" content="{{ $documentSeo['description'] }}">
            @endif
            @if (! empty($documentSeo['og_image']))
                <meta data-inertia="og:image" property="og:image" content="{{ $documentSeo['og_image'] }}">
            @endif
            <meta data-inertia="twitter:card" name="twitter:card" content="summary">
            <meta data-inertia="twitter:title" name="twitter:title" content="{{ $documentSeo['title'] ?? 'KORI CAISSE' }}">
            @if (! empty($documentSeo['json_ld']))
                {{-- JSON_HEX_TAG évite une sortie de balise script depuis une description CMS --}}
                <script type="application/ld+json">{!! json_encode($documentSeo['json_ld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS) !!}</script>
            @endif
        @else
            @unless (app()->isProduction())
                <meta name="robots" content="noindex, nofollow">
            @endunless
        @endisset
        <title inertia>{{ $documentSeo['title'] ?? config('app.name', 'KORI CAISSE') }}</title>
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
