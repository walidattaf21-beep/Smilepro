<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title') | SmilePro</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    {{-- Bunny Fonts in plaats van Google Fonts: geeft geen IP-adressen van bezoekers door aan Google (AVG). --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=atkinson-hyperlegible:400,700|gabarito:600,700&display=swap">
    {{-- style.css voor de basis (kleuren, knoppen, formulieren), dashboard.css voor de omgeving na het inloggen --}}
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
{{-- Alle pagina's na het inloggen gebruiken deze layout: een eigen balk met het menu van de rol, daaronder de inhoud. --}}
<body class="app">
    <a href="#inhoud" class="skiplink">Direct naar de inhoud</a>

    {{-- Balk bovenaan: logo en "Home" gaan naar de website, rechts de gebruiker en uitloggen --}}
    <header class="app-balk">
        <div class="app-balk-inhoud">
            <a href="{{ route('home') }}" class="app-logo">
                <img src="{{ asset('favicon.svg') }}" alt="" width="28" height="28">
                <span>SmilePro</span>
            </a>

            <a href="{{ route('home') }}" class="app-home"><span aria-hidden="true">&larr;</span> Home</a>

            <div class="app-account">
                <p class="app-gebruiker">
                    <span class="app-naam">{{ Auth::user()->name }}</span>
                    <span class="app-rol">{{ Auth::user()->getRolNaam() }}</span>
                </p>
                {{-- Uitloggen via POST met @csrf, zodat een andere site je niet ongemerkt kan uitloggen --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="app-uitloggen">Uitloggen</button>
                </form>
            </div>
        </div>
    </header>

    {{-- Desktop: menu links naast de inhoud. Mobiel: het menu als rij onder de balk. --}}
    <div class="app-omgeving">
        <nav class="app-menu" aria-label="Dashboardmenu">
            <p class="app-menu-kop">{{ Auth::user()->getRolNaam() }}</p>
            <ul>
                <li>
                    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Overzicht</a>
                </li>
                {{-- Alleen de onderdelen van de eigen rol (config/dashboard.php) --}}
                @foreach (config('dashboard.menu.' . Auth::user()->rol, []) as $onderdeel)
                    <li>
                        <a href="{{ route($onderdeel['route']) }}" @if (request()->routeIs($onderdeel['actief'])) aria-current="page" @endif>{{ $onderdeel['titel'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <main id="inhoud" class="app-inhoud">
            @if (session('succes'))
                <p class="flash flash-succes" role="status">{{ session('succes') }}</p>
            @endif

            @if (session('fout'))
                <p class="flash flash-fout" role="alert">{{ session('fout') }}</p>
            @endif

            @yield('dashboard')
        </main>
    </div>
</body>
</html>
