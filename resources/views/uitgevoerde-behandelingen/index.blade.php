@extends('layouts.dashboard')

@section('title', 'Behandelingen')

@section('dashboard')

    <h1 class="pagina-titel">Behandelingenoverzicht</h1>

    <p class="dashboard-intro">
        Bekijk beschikbare en uitgevoerde behandelingen.
    </p>

    {{-- Beschikbare behandelingen: alleen assistenten --}}
    @if (auth()->user()->heeftRol('assistent'))

        @include('behandelingen.catalogus')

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
                            <th scope="col" class="tabel-getal">
                                Prijs
                            </th>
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

                                    <a
                                        href="{{ route('patienten.show', $behandeling->patient_id) }}"
                                        class="patient-link"
                                    >
                                        {{ $behandeling->patient }}
                                    </a>

                                </td>

                                <td data-label="Behandeling">
                                    {{ $behandeling->behandeling }}
                                </td>

                                <td data-label="Tandarts">
                                    {{ $behandeling->tandarts }}
                                </td>

                                <td data-label="Prijs" class="tabel-getal bedrag">
                                    &euro;
                                    {{ number_format($behandeling->prijs, 2, ',', '.') }}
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