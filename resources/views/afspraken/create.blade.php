@extends('layouts.app')

@section('title', 'Afspraak maken')

@section('content')
    {{-- Voorlopige pagina: alleen bereikbaar na inloggen. De echte functie volgt in de PBI "Afspraak maken". --}}
    <section class="sectie">
        <div class="container pagina-smal">
            <p class="label">Afspraken</p>
            <h1 class="pagina-titel">Afspraak maken</h1>
            <p class="melding">Online een afspraak maken is binnenkort mogelijk.</p>

            <div class="pagina-acties">
                <a href="{{ route('home') }}" class="knop knop-secundair">Terug naar de homepagina</a>
            </div>
        </div>
    </section>
@endsection
