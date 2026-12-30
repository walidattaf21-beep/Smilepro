@extends('layouts.dashboard')

@section('title', 'Patiëntgegevens wijzigen')

@section('dashboard')

<div class="patient-wijzigen-pagina">

    {{-- Terug naar patiënten --}}
    <a
        href="{{ route('patienten.index') }}"
        class="patient-wijzigen-terug"
    >
        ← Terug naar patiënten
    </a>

    {{-- Header --}}
    <div class="patient-wijzigen-header">

        <h1 class="pagina-titel">
            Patiëntgegevens wijzigen
        </h1>

        <p>{{ $patient->naam }}</p>

        <span>
            Patiëntnummer:
            {{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}
        </span>

    </div>

    {{-- Databasefout --}}
    @if (session('fout'))

        <div class="patient-wijzig-fout" role="alert">
            {{ session('fout') }}
        </div>

    @endif

    <section class="patient-wijzigen-kaart">

        <h2>Persoonlijke gegevens</h2>

        <form
            method="POST"
            action="{{ route('patienten.update', $patient->id) }}"
            class="formulier patient-wijzigen-formulier"
            autocomplete="off"
            novalidate
        >

            @csrf
            @method('PUT')

            <div class="patient-formulier-grid">

                {{-- Naam --}}
                <div class="veld">

                    <label for="name">Volledige naam *</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $patient->naam) }}"
                        maxlength="255"
                        required
                        @error('name')
                            aria-invalid="true"
                            aria-describedby="name-fout"
                        @enderror
                    >

                    @error('name')

                        <p class="veld-fout" id="name-fout">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

                {{-- Geboortedatum --}}
                <div class="veld">

                    <label for="geboortedatum">
                        Geboortedatum *
                    </label>

                    <input
                        type="date"
                        id="geboortedatum"
                        name="geboortedatum"
                        value="{{ old('geboortedatum', \Illuminate\Support\Carbon::parse($patient->geboortedatum)->format('Y-m-d')) }}"
                        required
                        @error('geboortedatum')
                            aria-invalid="true"
                            aria-describedby="geboortedatum-fout"
                        @enderror
                    >

                    @error('geboortedatum')

                        <p class="veld-fout" id="geboortedatum-fout">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

                {{-- E-mailadres --}}
                <div class="veld">

                    <label for="email">E-mailadres *</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email', $patient->email) }}"
                        maxlength="255"
                        required
                        @error('email')
                            aria-invalid="true"
                            aria-describedby="email-fout"
                        @enderror
                    >

                    @error('email')

                        <p class="veld-fout" id="email-fout">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

                {{-- Telefoonnummer --}}
                <div class="veld">

                    <label for="telefoonnummer">
                        Telefoonnummer *
                    </label>

                    <input
                        type="tel"
                        id="telefoonnummer"
                        name="telefoonnummer"
                        value="{{ old('telefoonnummer', $patient->telefoonnummer) }}"
                        maxlength="15"
                        required
                        @error('telefoonnummer')
                            aria-invalid="true"
                            aria-describedby="telefoonnummer-fout"
                        @enderror
                    >

                    @error('telefoonnummer')

                        <p class="veld-fout" id="telefoonnummer-fout">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

            </div>

            <h2 class="patient-adres-titel">
                Adresgegevens
            </h2>

            <div class="patient-formulier-grid">

                {{-- Adres --}}
                <div class="veld patient-veld-volledig">

                    <label for="adres">Adres *</label>

                    <input
                        type="text"
                        id="adres"
                        name="adres"
                        value="{{ old('adres', $patient->adres) }}"
                        maxlength="255"
                        required
                        @error('adres')
                            aria-invalid="true"
                            aria-describedby="adres-fout"
                        @enderror
                    >

                    @error('adres')

                        <p class="veld-fout" id="adres-fout">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

                {{-- Postcode --}}
                <div class="veld">

                    <label for="postcode">Postcode *</label>

                    <input
                        type="text"
                        id="postcode"
                        name="postcode"
                        value="{{ old('postcode', $patient->postcode) }}"
                        maxlength="7"
                        required
                        @error('postcode')
                            aria-invalid="true"
                            aria-describedby="postcode-fout"
                        @enderror
                    >

                    @error('postcode')

                        <p class="veld-fout" id="postcode-fout">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

                {{-- Woonplaats --}}
                <div class="veld">

                    <label for="woonplaats">Woonplaats *</label>

                    <input
                        type="text"
                        id="woonplaats"
                        name="woonplaats"
                        value="{{ old('woonplaats', $patient->woonplaats) }}"
                        maxlength="100"
                        required
                        @error('woonplaats')
                            aria-invalid="true"
                            aria-describedby="woonplaats-fout"
                        @enderror
                    >

                    @error('woonplaats')

                        <p class="veld-fout" id="woonplaats-fout">
                            {{ $message }}
                        </p>

                    @enderror

                </div>

            </div>

            {{-- Knoppen --}}
            <div class="patient-wijzigen-knoppen">

                <a
                    href="{{ route('patienten.index') }}"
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