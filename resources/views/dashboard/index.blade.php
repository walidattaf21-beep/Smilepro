@extends('layouts.dashboard')

@section('title', 'Mijn dashboard')

@section('dashboard')
    <p class="label">Dashboard {{ $rolNaam }}</p>
    <h1 class="pagina-titel">Welkom, {{ Auth::user()->name }}.</h1>
    <p class="dashboard-intro">Kies hieronder of in het menu wat u wilt doen.</p>

    {{-- Alleen voor patiënten: de provider geeft dan een lijst (eventueel leeg) in plaats van null --}}
    @if ($afspraken !== null)
        <section class="dashboard-blok" aria-labelledby="komende-afspraken">
            <h2 class="blok-titel" id="komende-afspraken">Uw komende afspraken</h2>

            @if ($afsprakenMelding)
                <p class="melding" role="status">{{ $afsprakenMelding }}</p>
            @elseif (count($afspraken) === 0)
                <p class="melding" role="status">
                    U heeft nog geen afspraken gepland.
                    <a href="{{ route('vrije-tijden.index') }}">Bekijk de vrije tijden</a>.
                </p>
            @else
                <ul class="afspraken-lijst">
                    @foreach ($afspraken as $afspraak)
                        <li class="afspraak-regel">
                            <span class="afspraak-moment">
                                <span class="afspraak-dag">{{ \Illuminate\Support\Carbon::parse($afspraak->datum)->translatedFormat('l j F') }}</span>
                                <span class="afspraak-tijd">{{ $afspraak->begintijd }} – {{ $afspraak->eindtijd }}</span>
                            </span>
                            <span class="afspraak-wat">{{ $afspraak->behandeling }} <span class="afspraak-bij">bij {{ $afspraak->tandarts }}</span></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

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
