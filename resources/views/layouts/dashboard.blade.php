@extends('layouts.app')

{{-- Alle pagina's na het inloggen gebruiken deze layout: menu links (desktop) of bovenaan (mobiel), inhoud ernaast. --}}

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('content')
    <div class="container dashboard">
        <nav class="dashboard-menu" aria-label="Dashboardmenu">
            <ul>
                <li>
                    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Overzicht</a>
                </li>
            </ul>
        </nav>

        <div class="dashboard-inhoud">
            @yield('dashboard')
        </div>
    </div>
@endsection
