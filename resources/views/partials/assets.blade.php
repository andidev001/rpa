@php
    $manifestPath = public_path('build/manifest.json');
    $manifest = file_exists($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : [];
    $cssFile = $manifest['resources/css/app.css']['file'] ?? null;
    $jsFile = $manifest['resources/js/app.js']['file'] ?? null;
    $cssPath = $cssFile ? (parse_url(asset('build/' . $cssFile), PHP_URL_PATH) ?: '/build/' . $cssFile) : null;
    $jsPath = $jsFile ? (parse_url(asset('build/' . $jsFile), PHP_URL_PATH) ?: '/build/' . $jsFile) : null;
@endphp
@if(file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    @if($cssPath)
        <link rel="stylesheet" href="{{ $cssPath }}">
    @endif
    @if($jsPath)
        <script type="module" src="{{ $jsPath }}"></script>
    @endif
@endif
