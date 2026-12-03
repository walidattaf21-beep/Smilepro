@extends('layouts.dashboard')

@section('title', 'Behandeling registreren')

@section('dashboard')
    <p class="label">Agenda</p>
    <h1 class="pagina-titel">Behandeling registreren</h1>
    <p class="dashboard-intro">Leg vast wat u bij deze afspraak heeft gedaan. Dit komt in het dossier van de patiënt en op de factuur.</p>

    <div class="dashboard-paneel dashboard-blok">
        <dl class="gekozen-moment">
            <div>
                <dt>Patiënt</dt>
                <dd>{{ $afspraak->patient }}</dd>
            </div>
            <div>
                <dt>Afspraak</dt>
                <dd class="gekozen-dag">{{ \Illuminate\Support\Carbon::parse($afspraak->datum)->translatedFormat('l j F') }}, {{ $afspraak->begintijd }}</dd>
            </div>
            <div>
                <dt>Gepland</dt>
                <dd>{{ $afspraak->geplande_behandeling }}</dd>
            </div>
        </dl>

        <h2 class="blok-titel">Al geregistreerd</h2>
        @if (count($geregistreerd) === 0)
            <p class="tekst-gedempt">Er is nog niets geregistreerd bij deze afspraak.</p>
        @else
            <ul class="registraties">
                @foreach ($geregistreerd as $registratie)
                    <li>
                        <span class="registratie-kop">
                            <strong>{{ $registratie->behandeling }}</strong>
                            <span class="bedrag">&euro; {{ number_format($registratie->prijs, 2, ',', '.') }}</span>
                        </span>
                        @if ($registratie->opmerking)
                            <span class="tekst-gedempt">{{ $registratie->opmerking }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('uitgevoerde-behandelingen.store') }}" class="formulier formulier-scheiding" novalidate>
            @csrf
            <input type="hidden" name="afspraak_id" value="{{ $afspraak->id }}">

            <div class="veld">
                <label for="behandeling_id">Uitgevoerde behandeling</label>
                <select
                    id="behandeling_id"
                    name="behandeling_id"
                    required
                    @error('behandeling_id') aria-invalid="true" aria-describedby="behandeling_id-fout" @enderror
                >
                    <option value="">Kies een behandeling</option>
                    {{-- Standaard staat de geplande behandeling geselecteerd --}}
                    @foreach ($behandelingen as $behandeling)
                        <option value="{{ $behandeling->id }}" @selected((string) old('behandeling_id', $afspraak->behandeling_id) === (string) $behandeling->id)>{{ $behandeling->naam }}</option>
                    @endforeach
                </select>
                @error('behandeling_id')
                    <p class="veld-fout" id="behandeling_id-fout">{{ $message }}</p>
                @enderror
            </div>

            <div class="veld">
                <label for="opmerking">Opmerking voor het dossier <span class="veld-optioneel">(niet verplicht)</span></label>
                <textarea
                    id="opmerking"
                    name="opmerking"
                    rows="4"
                    maxlength="1000"
                    @error('opmerking') aria-invalid="true" aria-describedby="opmerking-fout" @enderror
                >{{ old('opmerking') }}</textarea>
                @error('opmerking')
                    <p class="veld-fout" id="opmerking-fout">{{ $message }}</p>
                @enderror
            </div>

            <div class="knoppen">
                <button type="submit" class="knop knop-primair">Behandeling registreren</button>
                <a href="{{ route('agenda.index', ['week' => $afspraak->datum]) }}" class="knop knop-secundair">Terug naar de agenda</a>
            </div>
        </form>
    </div>
@endsection
