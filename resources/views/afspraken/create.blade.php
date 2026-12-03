@extends('layouts.dashboard')

@section('title', 'Afspraak maken')

@section('dashboard')
    <p class="label">Afspraken</p>
    <h1 class="pagina-titel">Afspraak maken</h1>
    <p class="dashboard-intro">Kies waarvoor u komt en bevestig uw afspraak.</p>

    <div class="dashboard-paneel dashboard-blok">
        {{-- Het gekozen moment; de provider heeft al gecontroleerd dat het vrij is --}}
        <dl class="gekozen-moment">
            <div>
                <dt>Datum</dt>
                <dd class="gekozen-dag">{{ \Illuminate\Support\Carbon::parse($tijdslot->datum)->translatedFormat('l j F Y') }}</dd>
            </div>
            <div>
                <dt>Tijd</dt>
                <dd>{{ $tijdslot->begintijd }} – {{ $tijdslot->eindtijd }}</dd>
            </div>
            <div>
                <dt>Tandarts</dt>
                <dd>{{ $tijdslot->tandarts }}</dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('afspraken.store') }}" class="formulier" novalidate>
            @csrf
            <input type="hidden" name="tijdslot_id" value="{{ $tijdslot->id }}">

            <div class="veld">
                <label for="behandeling_id">Behandeling</label>
                <select
                    id="behandeling_id"
                    name="behandeling_id"
                    required
                    @error('behandeling_id') aria-invalid="true" aria-describedby="behandeling_id-fout" @enderror
                >
                    <option value="">Kies een behandeling</option>
                    @foreach ($behandelingen as $behandeling)
                        <option value="{{ $behandeling->id }}" @selected((string) old('behandeling_id') === (string) $behandeling->id)>{{ $behandeling->naam }}</option>
                    @endforeach
                </select>
                @error('behandeling_id')
                    <p class="veld-fout" id="behandeling_id-fout">{{ $message }}</p>
                @enderror
            </div>

            <div class="knoppen">
                <button type="submit" class="knop knop-primair">Afspraak bevestigen</button>
                <a href="{{ route('vrije-tijden.index') }}" class="knop knop-secundair">Ander moment kiezen</a>
            </div>
        </form>
    </div>
@endsection
