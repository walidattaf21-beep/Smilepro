@extends('layouts.app')

@section('title', 'Inloggen')

@section('content')
    <section class="sectie">
        <div class="container">
            <div class="formulier-paneel">
                <p class="label">Account</p>
                <h1 class="pagina-titel">Inloggen</h1>
                <p class="formulier-intro">Log in om een afspraak te maken of uw afspraken te bekijken.</p>

                {{-- novalidate: de browser controleert niets, zodat alle controles op de server gebeuren met Nederlandse meldingen --}}
                <form method="POST" action="{{ route('login.store') }}" class="formulier" novalidate>
                    @csrf

                    <div class="veld">
                        <label for="email">E-mailadres</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            autocomplete="email"
                            required
                            autofocus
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
                            autocomplete="current-password"
                            required
                            @error('password') aria-invalid="true" aria-describedby="password-fout" @enderror
                        >
                        @error('password')
                            <p class="veld-fout" id="password-fout">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="knop knop-primair">Inloggen</button>
                </form>

                <p class="formulier-voet">
                    Nog geen account? <a href="{{ route('registreren') }}">Registreer u hier</a>.
                </p>
            </div>
        </div>
    </section>
@endsection
