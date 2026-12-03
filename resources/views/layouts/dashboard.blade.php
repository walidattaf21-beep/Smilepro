@extends('layouts.app')

{{-- Alle pagina's na het inloggen gebruiken deze layout: menu links (desktop) of bovenaan (mobiel), inhoud ernaast. --}}

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('content')
    <div class="container dashboard">
        <nav class="dashboard-menu" aria-label="Dashboardmenu">
            <p class="dashboard-rol">{{ Auth::user()->getRolNaam() }}</p>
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

        <div class="dashboard-inhoud">
            @yield('dashboard')
        </div>
    </div>
@endsection
