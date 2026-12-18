<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        @vite('resources/css/absen-login.css')
    </head>
    <body class="absen-login-page">
        <div class="absen-login-wrap">{{ $slot }}</div>
        @fluxScripts
    </body>
</html>
