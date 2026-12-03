@extends('layouts.app')

@section('title', 'Geen toegang')

@section('content')
    {{-- Laravel toont deze pagina bij abort(403), bijvoorbeeld als de rol niet klopt (middleware ControleerRol) --}}
    <section class="sectie">
        <div class="container pagina-smal">
            <p class="label">Foutcode 403</p>
            <h1 class="pagina-titel">Geen toegang</h1>
            <p class="melding">U heeft geen toegang tot deze pagina. Deze pagina hoort bij een andere rol.</p>

            <div class="pagina-acties">
                @auth
                    <a href="{{ route('dashboard') }}" class="knop knop-primair">Naar mijn dashboard</a>
                @else
                    <a href="{{ route('home') }}" class="knop knop-primair">Naar de homepagina</a>
                @endauth
            </div>
        </div>
    </section>
@endsection
