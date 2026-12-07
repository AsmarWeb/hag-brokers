@php $seo = app(\App\Services\Seo\PublicSeo::class)->data(request()); @endphp

<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="icon" type="image/png" sizes="64x64" href="{{ asset('favicon.png') }}">
<link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
<meta name="theme-color" content="#07111f">

<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<meta name="author" content="HAG Brokers">
<meta name="robots" content="{{ $seo['indexable'] ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' }}">
@if ($seo['public'])
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    @foreach ($seo['alternates'] as $locale => $url)
        <link rel="alternate" hreflang="{{ $locale }}" href="{{ $url }}">
    @endforeach
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="HAG Brokers">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta property="og:locale" content="{{ $seo['language'] === 'ar' ? 'ar_AE' : 'en_AE' }}">

    @foreach ($seo['alternates'] as $locale => $url)
        @if (in_array($locale, ['ar', 'en'], true) && $locale !== $seo['language'])
            <meta property="og:locale:alternate" content="{{ $locale === 'ar' ? 'ar_AE' : 'en_AE' }}">
        @endif
    @endforeach

    @if ($seo['image'])
        <meta property="og:image" content="{{ $seo['image'] }}">
        <meta property="og:image:alt" content="{{ $seo['imageAlt'] }}">
        @if ($seo['imageMimeType'])
            <meta property="og:image:type" content="{{ $seo['imageMimeType'] }}">
        @endif
        @if ($seo['imageWidth'] && $seo['imageHeight'])
            <meta property="og:image:width" content="{{ $seo['imageWidth'] }}">
            <meta property="og:image:height" content="{{ $seo['imageHeight'] }}">
        @endif
        <meta name="twitter:image" content="{{ $seo['image'] }}">
        <meta name="twitter:image:alt" content="{{ $seo['imageAlt'] }}">
    @endif

    <meta name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
@endif
@if (config('seo.google_verification'))
    <meta name="google-site-verification" content="{{ config('seo.google_verification') }}">
@endif
@if (config('seo.bing_verification'))
    <meta name="msvalidate.01" content="{{ config('seo.bing_verification') }}">
@endif
@foreach ($seo['schemas'] as $schema)
    <script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) !!}</script>
@endforeach
