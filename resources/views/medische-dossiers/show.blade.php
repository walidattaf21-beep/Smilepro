@extends('layouts.dashboard')

@section('title', 'Medisch dossier')

@section('dashboard')

<div class="medisch-dossier">

    {{-- Terug naar behandelingen --}}
    <a href="{{ route('uitgevoerde-behandelingen.index') }}"
       class="dossier-terug">
        ← Terug naar behandelingen
    </a>

    {{-- Titel --}}
    <div class="dossier-header">

        <h1 class="pagina-titel">Medisch dossier</h1>

        <p>{{ $patient->naam }}</p>

        <span>Patiëntnummer: {{ $patient->id }}</span>

    </div>

    <div class="dossier-grid">

        {{-- Patiëntgegevens --}}
        <section class="dossier-kaart">

            <h2>Patiëntgegevens</h2>

            <dl class="dossier-gegevens">

                <dt>Naam</dt>
                <dd>{{ $patient->naam }}</dd>

                <dt>Geboortedatum</dt>
                <dd>
                    {{ $patient->geboortedatum
                        ? \Illuminate\Support\Carbon::parse($patient->geboortedatum)->format('d-m-Y')
                        : 'Niet geregistreerd' }}
                </dd>

                <dt>E-mailadres</dt>
                <dd>{{ $patient->email ?? 'Niet geregistreerd' }}</dd>

                <dt>Telefoonnummer</dt>
                <dd>{{ $patient->telefoonnummer ?? 'Niet geregistreerd' }}</dd>

                <dt>Adres</dt>
                <dd>{{ $patient->adres ?? 'Niet geregistreerd' }}</dd>

                <dt>Postcode</dt>
                <dd>{{ $patient->postcode ?? 'Niet geregistreerd' }}</dd>

                <dt>Woonplaats</dt>
                <dd>{{ $patient->woonplaats ?? 'Niet geregistreerd' }}</dd>

            </dl>

        </section>

        {{-- Medische gegevens --}}
        <section class="dossier-kaart">

            <h2>Medische gegevens</h2>

            <div class="dossier-informatie">

                <h3>Allergieën</h3>

                <p class="dossier-tekst">
                    {{ filled($medischDossier->allergieen)
                        ? $medischDossier->allergieen
                        : 'Niet geregistreerd' }}
                </p>

            </div>

            <div class="dossier-informatie">

                <h3>Medische informatie</h3>

                <p class="dossier-tekst">
                    {{ filled($medischDossier->medische_gegevens)
                        ? $medischDossier->medische_gegevens
                        : 'Niet geregistreerd' }}
                </p>

            </div>

            <div class="dossier-informatie">

                <h3>Medische opmerkingen</h3>

                <p class="dossier-tekst">
                    {{ filled($medischDossier->medische_opmerkingen)
                        ? $medischDossier->medische_opmerkingen
                        : 'Niet geregistreerd' }}
                </p>

            </div>

        </section>

    </div>

    {{-- Behandelgeschiedenis --}}
    <section class="dossier-kaart dossier-geschiedenis">

        <h2>Behandelgeschiedenis</h2>

        <div class="tabel-wrapper">

            <table class="tabel">

                <thead>
                    <tr>
                        <th>Datum</th>
                        <th>Behandeling</th>
                        <th>Tandarts</th>
                        <th>Opmerking</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($behandelingen as $behandeling)

                        <tr>

                            <td data-label="Datum">
                                {{ \Illuminate\Support\Carbon::parse($behandeling->datum)->format('d-m-Y') }}
                            </td>

                            <td data-label="Behandeling">
                                {{ $behandeling->behandeling }}
                            </td>

                            <td data-label="Tandarts">
                                {{ $behandeling->tandarts }}
                            </td>

                            <td data-label="Opmerking">
                                {{ $behandeling->opmerking ?? 'Geen opmerking' }}
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="4">
                                Er zijn nog geen behandelingen geregistreerd.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

</div>

@endsection