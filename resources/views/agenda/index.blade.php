@extends('layouts.dashboard')

@section('title', 'Agenda')

@section('dashboard')
    <p class="label">Agenda</p>
    <h1 class="pagina-titel">Mijn agenda</h1>
    <p class="dashboard-intro">
        Week van {{ $maandag->translatedFormat('j F') }} tot en met {{ $zondag->translatedFormat('j F Y') }}.
        @if (! $melding)
            {{ $aantalAfspraken === 1 ? '1 afspraak' : $aantalAfspraken . ' afspraken' }} in deze week.
        @endif
    </p>

    <nav class="week-navigatie" aria-label="Andere week kiezen">
        <a href="{{ route('agenda.index', ['week' => $vorigeWeek]) }}" class="knop knop-klein knop-secundair"><span aria-hidden="true">&larr;</span> Vorige week</a>
        @unless ($isDezeWeek)
            <a href="{{ route('agenda.index') }}" class="knop knop-klein knop-secundair">Deze week</a>
        @endunless
        <a href="{{ route('agenda.index', ['week' => $volgendeWeek]) }}" class="knop knop-klein knop-secundair">Volgende week <span aria-hidden="true">&rarr;</span></a>
    </nav>

    @if ($melding)
        <p class="melding dashboard-blok" role="status">{{ $melding }}</p>
    @elseif (count($dagen) === 0)
        <p class="melding dashboard-blok" role="status">
            U heeft in deze week geen beschikbaarheid ingesteld.
            <a href="{{ route('beschikbaarheid.create') }}">Beschikbaarheid instellen</a>.
        </p>
    @else
        @foreach ($dagen as $datum => $tijdsloten)
            <section class="dag dashboard-blok" aria-labelledby="dag-{{ $datum }}">
                <h2 class="dag-titel" id="dag-{{ $datum }}">
                    {{ \Illuminate\Support\Carbon::parse($datum)->translatedFormat('l j F') }}
                </h2>

                <ul class="agenda">
                    @foreach ($tijdsloten as $tijdslot)
                        {{-- Een tijdslot met afspraak krijgt een andere stijl dan een vrij tijdslot --}}
                        <li class="agenda-regel {{ $tijdslot->afspraak_id ? 'agenda-bezet' : 'agenda-vrij' }}">
                            <span class="agenda-tijd">{{ $tijdslot->begintijd }} – {{ $tijdslot->eindtijd }}</span>

                            @if ($tijdslot->afspraak_id)
                                <span class="agenda-afspraak">
                                    <a href="{{ route('patienten.show', $tijdslot->patient_id) }}" class="agenda-patient patient-link">{{ $tijdslot->patient }}</a>
                                    <span class="agenda-behandeling">{{ $tijdslot->behandeling }}</span>
                                    @if ($tijdslot->isBegonnen)
                                        <a href="{{ route('uitgevoerde-behandelingen.create', $tijdslot->afspraak_id) }}" class="agenda-actie">Behandeling registreren</a>
                                    @endif
                                </span>
                            @else
                                <span class="agenda-afspraak agenda-leeg">Vrij</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    @endif
@endsection
