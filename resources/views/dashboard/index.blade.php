@extends('layouts.dashboard')

@section('title', 'Mijn dashboard')

@section('dashboard')
    <p class="label">Dashboard {{ $rolNaam }}</p>
    <h1 class="pagina-titel">Welkom, {{ Auth::user()->name }}.</h1>
    <p class="dashboard-intro">Kies hieronder of in het menu wat u wilt doen.</p>

    {{-- Welke tegels er staan, bepaalt de provider op basis van de rol --}}
    @if (count($tegels) === 0)
        <p class="melding dashboard-blok">Voor uw rol staan nog geen onderdelen klaar.</p>
    @else
        <ul class="tegels">
            @foreach ($tegels as $tegel)
                <li>
                    <a href="{{ route($tegel['route']) }}" class="tegel">
                        <span class="tegel-titel">{{ $tegel['titel'] }} <span aria-hidden="true">&rarr;</span></span>
                        <span class="tegel-tekst">{{ $tegel['tekst'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
