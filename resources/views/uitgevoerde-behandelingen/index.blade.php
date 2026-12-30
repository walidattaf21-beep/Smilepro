@extends('layouts.dashboard')

@section('title', 'Behandelingen')

@section('dashboard')

    <h1 class="pagina-titel">Behandelingenoverzicht</h1>

    <p class="dashboard-intro">
        Bekijk beschikbare en uitgevoerde behandelingen.
    </p>

    {{-- Foutmelding medisch dossier --}}
    @if (session('fout'))
        <div class="melding melding-fout" role="alert">
            {{ session('fout') }}
        </div>
    @endif


    {{-- Beschikbare behandelingen: alleen assistenten --}}
    @if (auth()->user()->heeftRol('assistent'))

        @include('behandelingen.catalogus')

    @endif


    {{-- Te registreren behandelingen: alleen tandartsen --}}
    @if (
        auth()->user()->heeftRol('tandarts') &&
        ($registreerbareAfspraken ?? null) !== null
    )

        <section class="dashboard-paneel dashboard-blok registratie-overzicht">

            <h2 class="blok-titel">
                Te registreren behandelingen
            </h2>

            <p class="dashboard-intro">
                Selecteer een afspraak om een behandeling te registreren.
            </p>

            @if ($registratieMelding)

                <p class="melding" role="alert">
                    {{ $registratieMelding }}
                </p>

            @elseif (count($registreerbareAfspraken) === 0)

                <p class="tekst-gedempt">
                    Er zijn geen afspraken beschikbaar voor registratie.
                </p>

            @else

                <div class="tabel-wrapper">

                    <table class="tabel">

                        <thead>
                            <tr>
                                <th scope="col">Datum</th>
                                <th scope="col">Tijd</th>
                                <th scope="col">Patiënt</th>
                                <th scope="col">Behandeling</th>
                                <th scope="col">Actie</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ($registreerbareAfspraken as $afspraak)

                                <tr>

                                    <td data-label="Datum">
                                        {{ \Illuminate\Support\Carbon::parse($afspraak->datum)->format('d-m-Y') }}
                                    </td>

                                    <td data-label="Tijd">
                                        {{ substr($afspraak->begintijd, 0, 5) }}
                                    </td>

                                    <td data-label="Patiënt">
                                        {{ $afspraak->patient }}
                                    </td>

                                    <td data-label="Behandeling">
                                        {{ $afspraak->geplande_behandeling }}
                                    </td>

                                    <td data-label="Actie">

                                        <a
                                            href="{{ route('uitgevoerde-behandelingen.create', $afspraak->id) }}"
                                            class="knop knop-primair"
                                        >
                                            Behandeling registreren
                                        </a>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @endif

        </section>

    @endif


    {{-- Uitgevoerde behandelingen --}}
    <section class="dashboard-blok uitgevoerde-overzicht">

        <h2 class="blok-titel">
            Uitgevoerde behandelingen
        </h2>

        <p class="dashboard-intro">
            Alle behandelingen die de tandartsen hebben uitgevoerd,
            de nieuwste bovenaan.
        </p>

        @if ($melding)

            <p class="melding dashboard-blok" role="status">
                {{ $melding }}
            </p>

        @else

            <p class="tabel-telling dashboard-blok">

                {{ count($behandelingen) === 1
                    ? '1 behandeling'
                    : count($behandelingen) . ' behandelingen' }},

                waarvan {{ $nietGefactureerd }} nog niet gefactureerd

                @if (
                    $nietGefactureerd > 0 &&
                    auth()->user()->heeftRol('assistent')
                )

                    · <a href="{{ route('facturen.create') }}">
                        Factuur aanmaken
                    </a>

                @endif

            </p>

            <div class="tabel-wrapper">

                <table class="tabel">

                    <thead>
                        <tr>
                            <th scope="col">Datum</th>
                            <th scope="col">Patiënt</th>
                            <th scope="col">Behandeling</th>
                            <th scope="col">Tandarts</th>
                            <th scope="col" class="tabel-getal">Prijs</th>
                            <th scope="col">Factuur</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($behandelingen as $behandeling)

                            <tr>

                                <th scope="row" data-label="Datum">
                                    {{ \Illuminate\Support\Carbon::parse($behandeling->datum)->format('d-m-Y') }}
                                </th>

                                <td data-label="Patiënt">

                                    {{-- Tandarts kan het medisch dossier bekijken --}}
                                    @if (auth()->user()->heeftRol('tandarts'))

                                        <a
                                            href="{{ route('medische-dossiers.show', $behandeling->patient_id) }}"
                                            class="patient-link"
                                        >
                                            {{ $behandeling->patient }}
                                        </a>

                                    @else

                                        {{-- Assistent kan de patiëntgegevens bekijken --}}
                                        <a
                                            href="{{ route('patienten.show', $behandeling->patient_id) }}"
                                            class="patient-link"
                                        >
                                            {{ $behandeling->patient }}
                                        </a>

                                    @endif

                                </td>

                                <td data-label="Behandeling">
                                    {{ $behandeling->behandeling }}
                                </td>

                                <td data-label="Tandarts">
                                    {{ $behandeling->tandarts }}
                                </td>

                                <td data-label="Prijs" class="tabel-getal bedrag">
                                    &euro; {{ number_format($behandeling->prijs, 2, ',', '.') }}
                                </td>

                                <td data-label="Factuur">

                                    @if ($behandeling->factuurnummer)

                                        {{ $behandeling->factuurnummer }}

                                    @else

                                        <span class="status status-open">
                                            Nog open
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

    </section>

@endsection