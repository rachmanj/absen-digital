<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ $title ?? config('app.name') }}</title>

<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#18181b">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
<link rel="apple-touch-icon" href="/icons/icon-192.png">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/css/absen-theme.css', 'resources/js/app.js'])
<script>
    try {
        if (! localStorage.getItem('flux.appearance')) {
            localStorage.setItem('flux.appearance', 'light');
        }
    } catch (error) {}
</script>
@fluxAppearance
