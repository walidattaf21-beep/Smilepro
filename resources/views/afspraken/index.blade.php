@extends('layouts.app')

@section('title', 'Mijn afspraken')

@section('content')
    {{-- Voorlopige pagina: alleen bereikbaar na inloggen. De echte functie volgt in de PBI "Eigen afspraken bekijken". --}}
    <section class="sectie">
        <div class="container pagina-smal">
            <p class="label">Afspraken</p>
            <h1 class="pagina-titel">Mijn afspraken</h1>
            <p class="melding">Hier ziet u binnenkort uw geplande afspraken.</p>

            <div class="pagina-acties">
                <a href="{{ route('home') }}" class="knop knop-secundair">Terug naar de homepagina</a>
            </div>
        </div>
    </section>
@endsection
