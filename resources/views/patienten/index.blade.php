@extends('layouts.dashboard')

@section('title', 'Patiënten')

@section('dashboard')
    <p class="label">Patiënten</p>
    <h1 class="pagina-titel">Patiëntenoverzicht</h1>
    <p class="dashboard-intro">Alle geregistreerde patiënten van SmilePro, op alfabetische volgorde.</p>

    @if ($melding)
        <p class="melding dashboard-blok" role="status">{{ $melding }}</p>
    @else
        <p class="tabel-telling dashboard-blok">{{ count($patienten) === 1 ? '1 patiënt' : count($patienten) . ' patiënten' }}</p>

        {{-- Op mobiel wordt elke rij een kaartje; data-label geeft dan de kolomnaam bij elke waarde --}}
        <div class="tabel-wrapper">
            <table class="tabel">
                <thead>
                    <tr>
                        <th scope="col">Naam</th>
                        <th scope="col">Geboortedatum</th>
                        <th scope="col">E-mailadres</th>
                        <th scope="col">Telefoon</th>
                        <th scope="col">Woonplaats</th>
                        <th scope="col" class="tabel-getal">Afspraken</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($patienten as $patient)
                        <tr>
                            <th scope="row" data-label="Naam"><a href="{{ route('patienten.show', $patient->id) }}" class="patient-link">{{ $patient->naam }}</a></th>
                            <td data-label="Geboortedatum">{{ \Illuminate\Support\Carbon::parse($patient->geboortedatum)->format('d-m-Y') }}</td>
                            <td data-label="E-mailadres" class="tabel-breekbaar">{{ $patient->email }}</td>
                            <td data-label="Telefoon">{{ $patient->telefoonnummer }}</td>
                            <td data-label="Woonplaats">{{ $patient->woonplaats }}</td>
                            <td data-label="Afspraken" class="tabel-getal">{{ $patient->aantal_afspraken }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
