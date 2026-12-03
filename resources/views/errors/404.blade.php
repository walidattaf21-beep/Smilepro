@extends('layouts.app')

@section('title', 'Pagina niet gevonden')

@section('content')
    {{-- Laravel toont deze pagina bij een adres of record dat niet bestaat (abort(404)) --}}
    <section class="sectie">
        <div class="container pagina-smal">
            <p class="label">Foutcode 404</p>
            <h1 class="pagina-titel">Pagina niet gevonden</h1>
            <p class="melding">Deze pagina of dit gegeven bestaat niet (meer). Controleer het adres of ga terug.</p>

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
