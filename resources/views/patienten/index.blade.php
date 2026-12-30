@extends('layouts.dashboard')

@section('title', 'Patiënten')

@section('dashboard')

    <div class="pagina-kop">

        <div>

            <h1 class="pagina-titel">Patiënten</h1>

            <p class="dashboard-intro">
                Alle geregistreerde patiënten van SmilePro,
                op alfabetische volgorde.
            </p>

        </div>

        {{-- Zoekformulier --}}
        <form
            method="GET"
            action="{{ route('patienten.index') }}"
            class="zoekformulier"
            role="search"
        >

            <label for="zoek" class="visueel-verborgen">
                Zoek op naam of patiëntnummer
            </label>

            <input
                type="search"
                id="zoek"
                name="zoek"
                value="{{ $zoekterm }}"
                maxlength="100"
                placeholder="Naam of patiëntnummer"
            >

            <button type="submit"
                    class="knop knop-secundair knop-klein">
                Zoeken
            </button>

        </form>

    </div>

    {{-- Happy flow --}}
    @if (session('succes'))

        <div class="patient-wijzig-succes" role="status">
            {{ session('succes') }}
        </div>

    @endif

    @if ($melding)

        <p class="melding dashboard-blok" role="status">

            {{ $melding }}

            @if ($zoekterm !== '')

                <a href="{{ route('patienten.index') }}">
                    Toon alle patiënten
                </a>

            @endif

        </p>

    @else

        <p class="tabel-telling dashboard-blok">

            {{ count($patienten) === 1
                ? '1 patiënt'
                : count($patienten) . ' patiënten' }}

            @if ($zoekterm !== '')

                gevonden met "{{ $zoekterm }}" ·

                <a href="{{ route('patienten.index') }}">
                    Toon alle patiënten
                </a>

            @endif

        </p>

        <div class="tabel-wrapper">

            <table class="tabel tabel-met-acties">

                <thead>
                    <tr>
                        <th scope="col">Patiëntnummer</th>
                        <th scope="col">Naam</th>
                        <th scope="col">Geboortedatum</th>
                        <th scope="col">Telefoon</th>
                        <th scope="col">Acties</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach ($patienten as $patient)

                        <tr>

                            <td data-label="Patiëntnummer" class="bedrag">
                                {{ str_pad($patient->id, 5, '0', STR_PAD_LEFT) }}
                            </td>

                            <th scope="row" data-label="Naam">
                                {{ $patient->naam }}
                            </th>

                            <td data-label="Geboortedatum">
                                {{ \Illuminate\Support\Carbon::parse($patient->geboortedatum)->format('d-m-Y') }}
                            </td>

                            <td data-label="Telefoon">
                                {{ $patient->telefoonnummer }}
                            </td>

                            <td class="tabel-actie">

                                <div class="patient-acties">

                                    {{-- Patiënt bekijken --}}
                                    <a
                                        href="{{ route('patienten.show', $patient->id) }}"
                                        class="knop knop-secundair knop-klein"
                                    >
                                        Bekijken

                                        <span class="visueel-verborgen">
                                            {{ $patient->naam }}
                                        </span>
                                    </a>

                                    {{-- Alleen assistenten mogen wijzigen --}}
                                    @if (auth()->user()->heeftRol('assistent'))

                                        <a
                                            href="{{ route('patienten.edit', $patient->id) }}"
                                            class="knop knop-primair knop-klein patient-wijzigen"
                                        >
                                            Wijzigen

                                            <span class="visueel-verborgen">
                                                {{ $patient->naam }}
                                            </span>
                                        </a>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @endif

@endsection