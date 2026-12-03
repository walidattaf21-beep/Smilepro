@extends('layouts.app')

@section('title', 'Registreren')

@section('content')
    <section class="sectie">
        <div class="container">
            <div class="formulier-paneel">
                <p class="label">Account</p>
                <h1 class="pagina-titel">Registreren</h1>
                <p class="formulier-intro">Maak een account aan om online afspraken te maken en te bekijken.</p>

                {{-- novalidate: de browser controleert niets, zodat alle controles op de server gebeuren met Nederlandse meldingen --}}
                <form method="POST" action="{{ route('registreren.store') }}" class="formulier" novalidate>
                    @csrf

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

                    <button type="submit" class="knop knop-primair">Account aanmaken</button>
                </form>

                <p class="formulier-voet">
                    Heeft u al een account? <a href="{{ route('login') }}">Log hier in</a>.
                </p>
            </div>
        </div>
    </section>
@endsection
