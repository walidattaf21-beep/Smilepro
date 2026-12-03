@extends('layouts.dashboard')

@section('title', 'Vrije tijden')

@section('dashboard')
    <p class="label">Afspraken</p>
    <h1 class="pagina-titel">Vrije tijden</h1>
    <p class="dashboard-intro">Op deze momenten heeft een tandarts nog tijd voor u. Elke afspraak duurt 30 minuten.</p>

    {{-- De provider bepaalt of er een melding is; de view laat alleen zien --}}
    @if ($melding)
        <p class="melding dashboard-blok" role="status">{{ $melding }}</p>
    @else
        @foreach ($dagen as $datum => $tijdsloten)
            <section class="dag dashboard-blok" aria-labelledby="dag-{{ $datum }}">
                <h2 class="dag-titel" id="dag-{{ $datum }}">
                    {{ \Illuminate\Support\Carbon::parse($datum)->translatedFormat('l j F') }}
                </h2>

                <ul class="tijdsloten">
                    @foreach ($tijdsloten as $tijdslot)
                        <li class="tijdslot">
                            <span class="tijdslot-tijd">{{ $tijdslot->begintijd }} – {{ $tijdslot->eindtijd }}</span>
                            <span class="tijdslot-tandarts">{{ $tijdslot->tandarts }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    @endif
@endsection
