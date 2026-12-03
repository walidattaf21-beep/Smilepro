<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title') | Tandartspraktijk SmilePro</title>

    {{-- Favicon: SVG voor moderne browsers, .ico als terugval, apple-touch-icon voor een snelkoppeling op de iPhone --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    {{-- Bunny Fonts in plaats van Google Fonts: geeft geen IP-adressen van bezoekers door aan Google (AVG). --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=atkinson-hyperlegible:400,700|gabarito:600,700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    {{-- Extra stylesheets van een onderliggende layout, bijvoorbeeld het dashboard --}}
    @stack('styles')
</head>
<body>
    {{-- Voor toetsenbordgebruikers: met één Tab-toets direct langs het menu naar de inhoud --}}
    <a href="#inhoud" class="skiplink">Direct naar de inhoud</a>

    <header class="site-header">
        <div class="container header-inhoud">
            <a href="{{ route('home') }}" class="logo">
                <img src="{{ asset('favicon.svg') }}" alt="" width="32" height="32">
                <span>Smile<span class="logo-pro">Pro</span></span>
            </a>

            <nav class="hoofdmenu" aria-label="Hoofdmenu">
                <ul>
                    <li><a href="{{ route('home') }}#afspraken">Afspraken</a></li>
                    <li><a href="{{ route('home') }}#behandelingen">Behandelingen</a></li>
                    <li><a href="{{ route('home') }}#team">Ons team</a></li>
                </ul>
            </nav>

            <div class="account">
                @auth
                    <span class="account-naam">{{ Auth::user()->name }}</span>
                    <a href="{{ route('dashboard') }}" class="account-link">Mijn dashboard</a>
                    {{-- Uitloggen via POST met @csrf, zodat een andere site je niet ongemerkt kan uitloggen --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="knop knop-klein knop-secundair">Uitloggen</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="account-link">Inloggen</a>
                    <a href="{{ route('registreren') }}" class="knop knop-klein knop-primair">Registreren</a>
                @endauth
            </div>
        </div>
    </header>

    <main id="inhoud">
        @if (session('succes'))
            <div class="container">
                <p class="flash flash-succes" role="status">{{ session('succes') }}</p>
            </div>
        @endif

        @if (session('fout'))
            <div class="container">
                <p class="flash flash-fout" role="alert">{{ session('fout') }}</p>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; {{ date('Y') }} Tandartspraktijk SmilePro</p>
        </div>
    </footer>
</body>
</html>
