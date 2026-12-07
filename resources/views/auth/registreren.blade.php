@extends('layouts.app')

@section('title', 'Registreren als patiënt')

@section('content')
    <section class="sectie">
        <div class="container">
            <div class="formulier-paneel formulier-paneel-breed">
                <p class="label">Account</p>
                <h1 class="pagina-titel">Registreren als patiënt</h1>
                <p class="formulier-intro">Maak een account aan om online afspraken te maken en uw facturen te bekijken.</p>

                {{-- novalidate: de browser controleert niets, zodat alle controles op de server gebeuren met Nederlandse meldingen --}}
                <form method="POST" action="{{ route('registreren.store') }}" class="formulier" novalidate>
                    @csrf

                    <fieldset class="veldgroep">
                        <legend>Uw account</legend>

                        <div class="veld">
                            <label for="name">Naam</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                autocomplete="name"
                                maxlength="255"
                                required
                                autofocus
                                @error('name') aria-invalid="true" aria-describedby="name-fout" @enderror
                            >
                            @error('name')
                                <p class="veld-fout" id="name-fout">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="veld">
                            <label for="email">E-mailadres</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                autocomplete="email"
                                maxlength="255"
                                required
                                @error('email') aria-invalid="true" aria-describedby="email-fout" @enderror
                            >
                            @error('email')
                                <p class="veld-fout" id="email-fout">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="veld">
                            <label for="password">Wachtwoord</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="new-password"
                                required
                                aria-describedby="password-hulp @error('password') password-fout @enderror"
                                @error('password') aria-invalid="true" @enderror
                            >
                            <p class="veld-hulp" id="password-hulp">Minimaal 8 tekens.</p>
                            @error('password')
                                <p class="veld-fout" id="password-fout">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="veld">
                            <label for="password_confirmation">Herhaal wachtwoord</label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                required
                            >
                        </div>
                    </fieldset>

                    <fieldset class="veldgroep">
                        <legend>Uw gegevens</legend>

                        <div class="veld">
                            <label for="geboortedatum">Geboortedatum</label>
                            <input
                                id="geboortedatum"
                                name="geboortedatum"
                                type="date"
                                value="{{ old('geboortedatum') }}"
                                autocomplete="bday"
                                required
                                @error('geboortedatum') aria-invalid="true" aria-describedby="geboortedatum-fout" @enderror
                            >
                            @error('geboortedatum')
                                <p class="veld-fout" id="geboortedatum-fout">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="veld">
                            <label for="telefoonnummer">Telefoonnummer</label>
                            <input
                                id="telefoonnummer"
                                name="telefoonnummer"
                                type="tel"
                                value="{{ old('telefoonnummer') }}"
                                autocomplete="tel"
                                maxlength="15"
                                required
                                @error('telefoonnummer') aria-invalid="true" aria-describedby="telefoonnummer-fout" @enderror
                            >
                            @error('telefoonnummer')
                                <p class="veld-fout" id="telefoonnummer-fout">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="veld">
                            <label for="adres">Straat en huisnummer</label>
                            <input
                                id="adres"
                                name="adres"
                                type="text"
                                value="{{ old('adres') }}"
                                autocomplete="street-address"
                                maxlength="255"
                                required
                                @error('adres') aria-invalid="true" aria-describedby="adres-fout" @enderror
                            >
                            @error('adres')
                                <p class="veld-fout" id="adres-fout">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Postcode en woonplaats staan vanaf 640px naast elkaar --}}
                        <div class="veld-rij">
                            <div class="veld">
                                <label for="postcode">Postcode</label>
                                <input
                                    id="postcode"
                                    name="postcode"
                                    type="text"
                                    value="{{ old('postcode') }}"
                                    autocomplete="postal-code"
                                    maxlength="7"
                                    required
                                    @error('postcode') aria-invalid="true" aria-describedby="postcode-fout" @enderror
                                >
                                @error('postcode')
                                    <p class="veld-fout" id="postcode-fout">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="veld">
                                <label for="woonplaats">Woonplaats</label>
                                <input
                                    id="woonplaats"
                                    name="woonplaats"
                                    type="text"
                                    value="{{ old('woonplaats') }}"
                                    autocomplete="address-level2"
                                    maxlength="100"
                                    required
                                    @error('woonplaats') aria-invalid="true" aria-describedby="woonplaats-fout" @enderror
                                >
                                @error('woonplaats')
                                    <p class="veld-fout" id="woonplaats-fout">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </fieldset>

                    <button type="submit" class="knop knop-primair">Account aanmaken</button>
                </form>

                <p class="formulier-voet">
                    Heeft u al een account? <a href="{{ route('login') }}">Log hier in</a>.
                </p>
            </div>
        </div>
    </section>
@endsection
