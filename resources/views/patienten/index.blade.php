@extends('layouts.dashboard')

@section('title', 'Patiënten')

@section('dashboard')
    <div class="pagina-kop">
        <div>
            <h1 class="pagina-titel">Patiënten</h1>
            <p class="dashboard-intro">Alle geregistreerde patiënten van SmilePro, op alfabetische volgorde.</p>
        </div>

        {{-- GET-formulier: de zoekterm komt in de URL (?zoek=...), zo kun je een zoekresultaat ook delen of vernieuwen --}}
        <form method="GET" action="{{ route('patienten.index') }}" class="zoekformulier" role="search">
            <label for="zoek" class="visueel-verborgen">Zoek op naam of patiëntnummer</label>
            <input type="search" id="zoek" name="zoek" value="{{ $zoekterm }}" maxlength="100" placeholder="Naam of patiëntnummer">
            <button type="submit" class="knop knop-secundair knop-klein">Zoeken</button>
        </form>
    </div>

    @if ($melding)
        <p class="melding dashboard-blok" role="status">
            {{ $melding }}
            @if ($zoekterm !== '')
                <a href="{{ route('patienten.index') }}">Toon alle patiënten</a>
            @endif
        </p>
    @else
        <p class="tabel-telling dashboard-blok">
            {{ count($patienten) === 1 ? '1 patiënt' : count($patienten) . ' patiënten' }}
            @if ($zoekterm !== '')
                gevonden met "{{ $zoekterm }}" · <a href="{{ route('patienten.index') }}">Toon alle patiënten</a>
            @endif
        </p>

        {{-- Op mobiel wordt elke rij een kaartje; data-label geeft dan de kolomnaam bij elke waarde --}}
        <div class="tabel-wrapper">
            <table class="tabel tabel-met-acties">
                <thead>
                    <tr>
                        <th scope="col">Patiëntnummer</th>
                        <th scope="col">Naam</th>
                        <th scope="col">Geboortedatum</th>
                        <th scope="col">Telefoon</th>
                        <th scope="col"><span class="visueel-verborgen">Actie</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($patienten as $patient)
                        <tr>
                            <td data-label="Patiëntnummer" class="bedrag">{{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}</td>
                            <th scope="row" data-label="Naam">{{ $patient->naam }}</th>
                            <td data-label="Geboortedatum">{{ \Illuminate\Support\Carbon::parse($patient->geboortedatum)->format('d-m-Y') }}</td>
                            <td data-label="Telefoon">{{ $patient->telefoonnummer }}</td>
                            <td class="tabel-actie">
                                <a href="{{ route('patienten.show', $patient->id) }}" class="knop knop-secundair knop-klein">Bekijken<span class="visueel-verborgen"> {{ $patient->naam }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
