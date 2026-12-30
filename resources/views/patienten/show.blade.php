@extends('layouts.dashboard')

@section('title', $patient->naam)

@section('dashboard')

    {{-- Terug naar patiënten --}}
    <a href="{{ route('patienten.index') }}" class="terug-link">
        <span aria-hidden="true">&larr;</span> Alle patiënten
    </a>

    <h1 class="pagina-titel">{{ $patient->naam }}</h1>

    <p class="dashboard-intro">
        Patiënt sinds
        {{ \Illuminate\Support\Carbon::parse($patient->patient_sinds)->translatedFormat('j F Y') }}.
    </p>

    {{-- Patiëntgegevens --}}
    <section
        class="dashboard-paneel dashboard-blok"
        aria-labelledby="gegevens-titel"
    >

        <div class="patient-gegevens-header">

            <h2 class="blok-titel" id="gegevens-titel">
                Gegevens
            </h2>

            {{-- Alleen assistenten mogen wijzigen --}}
            @if (auth()->user()->heeftRol('assistent'))

                <div class="patient-wijzig-actie">

                    <a
                        href="{{ route('patienten.edit', $patient->id) }}"
                        class="knop knop-primair"
                    >
                        Patiëntgegevens wijzigen
                    </a>

                </div>

            @endif

        </div>

        <dl class="gegevens-lijst">

            <div>
                <dt>Geboortedatum</dt>

                <dd>
                    {{ \Illuminate\Support\Carbon::parse($patient->geboortedatum)->format('d-m-Y') }}
                </dd>
            </div>

            <div>
                <dt>E-mailadres</dt>

                <dd class="tabel-breekbaar">
                    {{ $patient->email }}
                </dd>
            </div>

            <div>
                <dt>Telefoon</dt>

                <dd>
                    {{ $patient->telefoonnummer }}
                </dd>
            </div>

            <div>
                <dt>Adres</dt>

                <dd>
                    {{ $patient->adres }}<br>
                    {{ $patient->postcode }} {{ $patient->woonplaats }}
                </dd>
            </div>

        </dl>

    </section>

    {{-- Behandeldossier --}}
    <section class="dashboard-blok" aria-labelledby="dossier-titel">

        <h2 class="blok-titel" id="dossier-titel">
            Behandeldossier
        </h2>

        @if (count($dossier) === 0)

            <p class="melding" role="status">
                Er zijn nog geen behandelingen bij deze patiënt geregistreerd.
            </p>

        @else

            <div class="tabel-wrapper">

                <table class="tabel">

                    <thead>
                        <tr>
                            <th scope="col">Datum</th>
                            <th scope="col">Behandeling</th>
                            <th scope="col">Tandarts</th>
                            <th scope="col">Opmerking</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($dossier as $regel)

                            <tr>

                                <th scope="row" data-label="Datum">
                                    {{ \Illuminate\Support\Carbon::parse($regel->datum)->format('d-m-Y') }}
                                </th>

                                <td data-label="Behandeling">
                                    {{ $regel->behandeling }}
                                </td>

                                <td data-label="Tandarts">
                                    {{ $regel->tandarts }}
                                </td>

                                <td data-label="Opmerking" class="tabel-breekbaar">
                                    {{ $regel->opmerking ?? '–' }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

    </section>

    {{-- Afspraken --}}
    <section class="dashboard-blok" aria-labelledby="afspraken-titel">

        <h2 class="blok-titel" id="afspraken-titel">
            Afspraken
        </h2>

        @if (count($afspraken) === 0)

            <p class="melding" role="status">
                Deze patiënt heeft nog geen afspraken.
            </p>

        @else

            <div class="tabel-wrapper">

                <table class="tabel">

                    <thead>
                        <tr>
                            <th scope="col">Datum</th>
                            <th scope="col">Tijd</th>
                            <th scope="col">Tandarts</th>
                            <th scope="col">Behandeling</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($afspraken as $afspraak)

                            <tr>

                                <th scope="row" data-label="Datum">
                                    {{ \Illuminate\Support\Carbon::parse($afspraak->datum)->format('d-m-Y') }}
                                </th>

                                <td data-label="Tijd">
                                    {{ $afspraak->begintijd }}
                                </td>

                                <td data-label="Tandarts">
                                    {{ $afspraak->tandarts }}
                                </td>

                                <td data-label="Behandeling">
                                    {{ $afspraak->behandeling }}
                                </td>

                                <td data-label="Status">
                                    {{ $afspraak->isGeweest
                                        ? 'Geweest'
                                        : 'Gepland' }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

    </section>

@endsection