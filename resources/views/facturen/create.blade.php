@extends('layouts.dashboard')

@section('title', 'Factuur aanmaken')

@section('dashboard')
    <p class="label">Facturen</p>
    <h1 class="pagina-titel">Factuur aanmaken</h1>
    <p class="dashboard-intro">Patiënten met behandelingen die nog niet op een factuur staan. Eén factuur bevat alle open behandelingen van die patiënt.</p>

    {{-- Fout uit de validatie (patiënt bestaat niet), getoond als melding omdat er geen invoerveld is --}}
    @error('patient_id')
        <p class="flash flash-fout dashboard-blok" role="alert">{{ $message }}</p>
    @enderror

    @if ($melding)
        <p class="melding dashboard-blok" role="status">{{ $melding }}</p>
    @else
        <p class="tabel-telling dashboard-blok">{{ count($teFactureren) === 1 ? '1 patiënt' : count($teFactureren) . ' patiënten' }} met open behandelingen</p>

        <div class="tabel-wrapper">
            <table class="tabel tabel-met-acties">
                <thead>
                    <tr>
                        <th scope="col">Patiënt</th>
                        <th scope="col">Periode</th>
                        <th scope="col" class="tabel-getal">Behandelingen</th>
                        <th scope="col" class="tabel-getal">Totaal</th>
                        <th scope="col"><span class="visueel-verborgen">Actie</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($teFactureren as $regel)
                        <tr>
                            <th scope="row" data-label="Patiënt">{{ $regel->patient }}</th>
                            <td data-label="Periode">
                                {{ \Illuminate\Support\Carbon::parse($regel->eerste_datum)->format('d-m-Y') }}
                                @if ($regel->eerste_datum !== $regel->laatste_datum)
                                    – {{ \Illuminate\Support\Carbon::parse($regel->laatste_datum)->format('d-m-Y') }}
                                @endif
                            </td>
                            <td data-label="Behandelingen" class="tabel-getal">{{ $regel->aantal_behandelingen }}</td>
                            <td data-label="Totaal" class="tabel-getal bedrag">&euro; {{ number_format($regel->totaalbedrag, 2, ',', '.') }}</td>
                            <td class="tabel-actie">
                                <form method="POST" action="{{ route('facturen.store') }}">
                                    @csrf
                                    <input type="hidden" name="patient_id" value="{{ $regel->patient_id }}">
                                    <button type="submit" class="knop knop-primair knop-klein">Factuur aanmaken</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
