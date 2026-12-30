@extends('layouts.dashboard')

@section('title', 'Behandeling registreren')

@section('dashboard')

<div class="registratie-pagina">

    {{-- Terug naar behandelingen --}}
    <a href="{{ route('uitgevoerde-behandelingen.index') }}"
       class="registratie-terug">
        ← Terug naar behandelingen
    </a>

    {{-- Header --}}
    <div class="registratie-header">

        <h1 class="pagina-titel">
            Behandeling registreren
        </h1>

        <p>
            Registreer een uitgevoerde behandeling van
            {{ $afspraak->patient }}.
        </p>

    </div>

    {{-- Happy flow --}}
    @if (session('succes'))

        <div class="registratie-succes" role="status">
            {{ session('succes') }}
        </div>

    @endif

    {{-- Unhappy flow --}}
    @if (session('fout'))

        <div class="registratie-fout" role="alert">
            {{ session('fout') }}
        </div>

    @endif

    <div class="registratie-grid">

        {{-- Afspraakgegevens --}}
        <section class="registratie-kaart">

            <h2>Afspraakgegevens</h2>

            <dl class="registratie-gegevens">

                <dt>Patiënt</dt>
                <dd>{{ $afspraak->patient }}</dd>

                <dt>Datum</dt>
                <dd>
                    {{ \Illuminate\Support\Carbon::parse($afspraak->datum)->format('d-m-Y') }}
                </dd>

                <dt>Begintijd</dt>
                <dd>{{ $afspraak->begintijd }}</dd>

                <dt>Eindtijd</dt>
                <dd>{{ $afspraak->eindtijd }}</dd>

                <dt>Tandarts</dt>
                <dd>{{ auth()->user()->name }}</dd>

                <dt>Geplande behandeling</dt>
                <dd>{{ $afspraak->geplande_behandeling }}</dd>

            </dl>

        </section>

        {{-- Registratieformulier --}}
        <section class="registratie-kaart">

            <h2>Behandelgegevens</h2>

            <form
                method="POST"
                action="{{ route('uitgevoerde-behandelingen.store') }}"
                class="formulier registratie-formulier"
                novalidate
            >

                @csrf

                <input
                    type="hidden"
                    name="afspraak_id"
                    value="{{ $afspraak->id }}"
                >

                @error('afspraak_id')
                    <p class="veld-fout">{{ $message }}</p>
                @enderror

                <div class="veld">

                    <label for="behandeling_id">
                        Uitgevoerde behandeling *
                    </label>

                    <select
                        id="behandeling_id"
                        name="behandeling_id"
                        required
                        @error('behandeling_id')
                            aria-invalid="true"
                            aria-describedby="behandeling_id-fout"
                        @enderror
                    >

                        <option value="">
                            Selecteer een behandeling
                        </option>

                        @foreach ($behandelingen as $behandeling)

                            <option
                                value="{{ $behandeling->id }}"
                                @selected(
                                    (string) old('behandeling_id', $afspraak->behandeling_id)
                                    === (string) $behandeling->id
                                )
                            >
                                {{ $behandeling->naam }}
                            </option>

                        @endforeach

                    </select>

                    @error('behandeling_id')

                        <p class="veld-fout" id="behandeling_id-fout">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

                <div class="veld">

                    <label for="opmerking">
                        Opmerking voor het medisch dossier

                        <span class="veld-optioneel">
                            (niet verplicht)
                        </span>
                    </label>

                    <textarea
                        id="opmerking"
                        name="opmerking"
                        rows="5"
                        maxlength="1000"
                        placeholder="Beschrijf de uitgevoerde behandeling..."
                        @error('opmerking')
                            aria-invalid="true"
                            aria-describedby="opmerking-fout"
                        @enderror
                    >{{ old('opmerking') }}</textarea>

                    @error('opmerking')

                        <p class="veld-fout" id="opmerking-fout">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

                <div class="registratie-knoppen">

                    <a
                        href="{{ route('uitgevoerde-behandelingen.index') }}"
                        class="knop knop-secundair"
                    >
                        Annuleren
                    </a>

                    <button
                        type="submit"
                        class="knop knop-primair"
                    >
                        Opslaan
                    </button>

                </div>

            </form>

        </section>

    </div>

    {{-- Eerdere registraties bij deze afspraak --}}
    <section class="registratie-kaart registratie-geschiedenis">

        <h2>Al geregistreerde behandelingen bij deze afspraak</h2>

        @if (count($geregistreerd) === 0)

            <p class="tekst-gedempt">
                Er zijn nog geen behandelingen geregistreerd bij deze afspraak.
            </p>

        @else

            <div class="tabel-wrapper">

                <table class="tabel">

                    <thead>
                        <tr>
                            <th scope="col">Behandeling</th>
                            <th scope="col">Prijs</th>
                            <th scope="col">Opmerking</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($geregistreerd as $registratie)

                            <tr>

                                <td data-label="Behandeling">
                                    {{ $registratie->behandeling }}
                                </td>

                                <td data-label="Prijs">
                                    &euro;
                                    {{ number_format($registratie->prijs, 2, ',', '.') }}
                                </td>

                                <td data-label="Opmerking">
                                    {{ $registratie->opmerking ?? 'Geen opmerking' }}
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @endif

    </section>

    <a
        href="{{ route('agenda.index', ['week' => $afspraak->datum]) }}"
        class="registratie-terug"
    >
        ← Terug naar de agenda
    </a>

</div>

@endsection