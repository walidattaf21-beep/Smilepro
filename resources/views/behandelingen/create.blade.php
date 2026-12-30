@extends('layouts.dashboard')

@section('title', 'Behandeling toevoegen')

@section('dashboard')

<div class="behandeling-toevoegen-pagina">

    {{-- Terug naar behandelingen --}}
    <a
        href="{{ route('uitgevoerde-behandelingen.index') }}"
        class="toevoegen-terug"
    >
        ← Terug naar behandelingen
    </a>

    {{-- Header --}}
    <div class="toevoegen-header">

        <h1 class="pagina-titel">
            Behandeling toevoegen
        </h1>

        <p>
            Voeg een nieuwe behandeling toe aan de tandartspraktijk.
        </p>

    </div>

    {{-- Databasefout --}}
    @if (session('fout'))

        <div class="toevoegen-fout" role="alert">
            {{ session('fout') }}
        </div>

    @endif

    <section class="toevoegen-kaart">

        <h2>Behandelingsgegevens</h2>

        <form
            method="POST"
            action="{{ route('behandelingen.store') }}"
            class="formulier toevoegen-formulier"
            novalidate
        >

            @csrf

            {{-- Naam --}}
            <div class="veld">

                <label for="naam">
                    Naam behandeling *
                </label>

                <input
                    type="text"
                    id="naam"
                    name="naam"
                    value="{{ old('naam') }}"
                    placeholder="Bijvoorbeeld: Tandartscontrole"
                    maxlength="100"
                    required
                    @error('naam')
                        aria-invalid="true"
                        aria-describedby="naam-fout"
                    @enderror
                >

                @error('naam')

                    <p class="veld-fout" id="naam-fout">
                        {{ $message }}
                    </p>

                @enderror

            </div>

            {{-- Omschrijving --}}
            <div class="veld">

                <label for="omschrijving">
                    Omschrijving *
                </label>

                <textarea
                    id="omschrijving"
                    name="omschrijving"
                    rows="5"
                    maxlength="255"
                    placeholder="Beschrijf de behandeling..."
                    required
                    @error('omschrijving')
                        aria-invalid="true"
                        aria-describedby="omschrijving-fout"
                    @enderror
                >{{ old('omschrijving') }}</textarea>

                @error('omschrijving')

                    <p class="veld-fout" id="omschrijving-fout">
                        {{ $message }}
                    </p>

                @enderror

            </div>

            {{-- Prijs --}}
            <div class="veld">

                <label for="prijs">
                    Prijs (€) *
                </label>

                <input
                    type="number"
                    id="prijs"
                    name="prijs"
                    value="{{ old('prijs') }}"
                    placeholder="0.00"
                    min="0"
                    max="999999.99"
                    step="0.01"
                    required
                    @error('prijs')
                        aria-invalid="true"
                        aria-describedby="prijs-fout"
                    @enderror
                >

                @error('prijs')

                    <p class="veld-fout" id="prijs-fout">
                        {{ $message }}
                    </p>

                @enderror

            </div>

            {{-- Status --}}
            <div class="toevoegen-status">

                <span class="catalogus-status actief">
                    Actief
                </span>

                <p>
                    De nieuwe behandeling is direct beschikbaar
                    na het opslaan.
                </p>

            </div>

            {{-- Knoppen --}}
            <div class="toevoegen-knoppen">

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

@endsection