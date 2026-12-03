@extends('layouts.dashboard')

@section('title', 'Openstaande facturen')

@section('dashboard')
    <p class="label">Facturen</p>
    <h1 class="pagina-titel">Openstaande facturen</h1>
    <p class="dashboard-intro">Facturen die nog niet betaald zijn. De factuur die het eerst vervalt staat bovenaan.</p>

    @if ($melding)
        <p class="melding dashboard-blok" role="status">{{ $melding }}</p>
    @else
        <p class="tabel-telling dashboard-blok">
            {{ count($facturen) === 1 ? '1 factuur' : count($facturen) . ' facturen' }},
            samen &euro; {{ number_format($totaal, 2, ',', '.') }}
            @if ($aantalVerlopen > 0)
                · <span class="tekst-fout">{{ $aantalVerlopen }} verlopen</span>
            @endif
        </p>

        <div class="tabel-wrapper">
            <table class="tabel">
                <thead>
                    <tr>
                        <th scope="col">Factuur</th>
                        <th scope="col">Patiënt</th>
                        <th scope="col">Factuurdatum</th>
                        <th scope="col">Vervaldatum</th>
                        <th scope="col" class="tabel-getal">Behandelingen</th>
                        <th scope="col" class="tabel-getal">Bedrag</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($facturen as $factuur)
                        <tr>
                            <th scope="row" data-label="Factuur">{{ $factuur->factuurnummer }}</th>
                            <td data-label="Patiënt"><a href="{{ route('patienten.show', $factuur->patient_id) }}" class="patient-link">{{ $factuur->patient }}</a></td>
                            <td data-label="Factuurdatum">{{ \Illuminate\Support\Carbon::parse($factuur->factuurdatum)->format('d-m-Y') }}</td>
                            <td data-label="Vervaldatum">{{ \Illuminate\Support\Carbon::parse($factuur->vervaldatum)->format('d-m-Y') }}</td>
                            <td data-label="Behandelingen" class="tabel-getal">{{ $factuur->aantal_behandelingen }}</td>
                            <td data-label="Bedrag" class="tabel-getal bedrag">&euro; {{ number_format($factuur->totaalbedrag, 2, ',', '.') }}</td>
                            <td data-label="Status">
                                @if ($factuur->isVerlopen)
                                    <span class="status status-verlopen">Verlopen</span>
                                @else
                                    <span class="status status-open">Open</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
