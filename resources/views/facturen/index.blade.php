@extends('layouts.dashboard')

@section('title', 'Mijn facturen')

@section('dashboard')
    <p class="label">Facturen</p>
    <h1 class="pagina-titel">Mijn facturen</h1>
    <p class="dashboard-intro">Uw facturen van SmilePro, de nieuwste bovenaan.</p>

    @if ($melding)
        <p class="melding dashboard-blok" role="status">{{ $melding }}</p>
    @else
        <p class="tabel-telling dashboard-blok">
            @if ($nogTeBetalen > 0)
                Nog te betalen: &euro; {{ number_format($nogTeBetalen, 2, ',', '.') }}
            @else
                Alles is betaald. Dank u wel!
            @endif
        </p>

        <div class="tabel-wrapper">
            <table class="tabel">
                <thead>
                    <tr>
                        <th scope="col">Factuur</th>
                        <th scope="col">Factuurdatum</th>
                        <th scope="col">Betalen vóór</th>
                        <th scope="col" class="tabel-getal">Behandelingen</th>
                        <th scope="col" class="tabel-getal">Bedrag</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($facturen as $factuur)
                        <tr>
                            <th scope="row" data-label="Factuur">{{ $factuur->factuurnummer }}</th>
                            <td data-label="Factuurdatum">{{ \Illuminate\Support\Carbon::parse($factuur->factuurdatum)->format('d-m-Y') }}</td>
                            <td data-label="Betalen vóór">{{ \Illuminate\Support\Carbon::parse($factuur->vervaldatum)->format('d-m-Y') }}</td>
                            <td data-label="Behandelingen" class="tabel-getal">{{ $factuur->aantal_behandelingen }}</td>
                            <td data-label="Bedrag" class="tabel-getal bedrag">&euro; {{ number_format($factuur->totaalbedrag, 2, ',', '.') }}</td>
                            <td data-label="Status">
                                @if ($factuur->status === 'betaald')
                                    <span class="status status-betaald">Betaald</span>
                                @elseif ($factuur->isVerlopen)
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
