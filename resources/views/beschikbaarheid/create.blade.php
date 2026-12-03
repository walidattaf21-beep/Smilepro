@extends('layouts.dashboard')

@section('title', 'Beschikbaarheid instellen')

@section('dashboard')
    <p class="label">Beschikbaarheid</p>
    <h1 class="pagina-titel">Beschikbaarheid instellen</h1>
    <p class="dashboard-intro">
        Kies een dag en de tijden waarop u afspraken kunt aannemen.
        Het systeem maakt daar tijdsloten van 30 minuten van, die patiënten kunnen kiezen.
    </p>

    <div class="dashboard-paneel dashboard-blok">
        {{-- novalidate: alle controles gebeuren op de server, met Nederlandse meldingen --}}
        <form method="POST" action="{{ route('beschikbaarheid.store') }}" class="formulier formulier-compact" novalidate>
            @csrf

            <div class="veld">
                <label for="datum">Datum</label>
                <input
                    id="datum"
                    name="datum"
                    type="date"
                    value="{{ old('datum') }}"
                    min="{{ now()->format('Y-m-d') }}"
                    required
                    @error('datum') aria-invalid="true" aria-describedby="datum-fout" @enderror
                >
                @error('datum')
                    <p class="veld-fout" id="datum-fout">{{ $message }}</p>
                @enderror
            </div>

            <div class="veld-rij veld-rij-gelijk">
                <div class="veld">
                    <label for="begintijd">Van</label>
                    <select
                        id="begintijd"
                        name="begintijd"
                        required
                        @error('begintijd') aria-invalid="true" aria-describedby="begintijd-fout" @enderror
                    >
                        <option value="">Kies een tijd</option>
                        @foreach ($tijden as $tijd)
                            <option value="{{ $tijd }}" @selected(old('begintijd') === $tijd)>{{ $tijd }}</option>
                        @endforeach
                    </select>
                    @error('begintijd')
                        <p class="veld-fout" id="begintijd-fout">{{ $message }}</p>
                    @enderror
                </div>

                <div class="veld">
                    <label for="eindtijd">Tot</label>
                    <select
                        id="eindtijd"
                        name="eindtijd"
                        required
                        @error('eindtijd') aria-invalid="true" aria-describedby="eindtijd-fout" @enderror
                    >
                        <option value="">Kies een tijd</option>
                        @foreach ($tijden as $tijd)
                            <option value="{{ $tijd }}" @selected(old('eindtijd') === $tijd)>{{ $tijd }}</option>
                        @endforeach
                    </select>
                    @error('eindtijd')
                        <p class="veld-fout" id="eindtijd-fout">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <button type="submit" class="knop knop-primair">Tijden toevoegen</button>
        </form>
    </div>
@endsection
