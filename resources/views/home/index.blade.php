@extends('layouts.app')

@section('title', 'Home')

@section('content')
    <section class="hero">
        <div class="container hero-inhoud">
            <div>
                <p class="label">Tandartspraktijk SmilePro</p>
                <h1>Goede mondzorg, van controle tot wortelkanaal.</h1>
                <p class="hero-tekst">
                    Bij SmilePro werken drie tandartsen, twee mondhygiënisten en vier tandartsassistenten
                    samen aan uw gebit, van de halfjaarlijkse controle tot een uitgebreide behandeling.
                </p>

                <div class="knoppen">
                    <a href="{{ route('vrije-tijden.index') }}" class="knop knop-primair">Afspraak maken</a>
                    <a href="#behandelingen" class="knop knop-secundair">Bekijk behandelingen</a>
                </div>
            </div>

            <img
                src="{{ asset('images/hero-controle.webp') }}"
                alt="Tandarts controleert het gebit van een lachende patiënt"
                width="1024"
                height="1024"
                class="foto hero-foto"
            >
        </div>
    </section>

    <section id="afspraken" class="sectie sectie-wit">
        <div class="container">
            <div class="afspraken-kop">
                <p class="label">Afspraken</p>
                <h2>Regel uw afspraak online.</h2>
                {{-- Alleen voor gasten: uitleg dat je hiervoor moet inloggen --}}
                @guest
                    <p class="afspraken-tekst">
                        Om een afspraak te maken of uw afspraken te bekijken, logt u eerst in.
                        Nog geen account? <a href="{{ route('registreren') }}">Registreer u hier</a>.
                    </p>
                @endguest
            </div>

            <ul class="afspraak-links">
                <li>
                    <a href="{{ route('vrije-tijden.index') }}" class="afspraak-link">
                        <span class="afspraak-link-titel">Afspraak maken <span aria-hidden="true">&rarr;</span></span>
                        <span class="afspraak-link-tekst">Kies een vrij moment bij een van onze tandartsen en een behandeling.</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('dashboard') }}" class="afspraak-link">
                        <span class="afspraak-link-titel">Mijn afspraken <span aria-hidden="true">&rarr;</span></span>
                        <span class="afspraak-link-tekst">Bekijk uw komende afspraken op uw dashboard.</span>
                    </a>
                </li>
            </ul>
        </div>
    </section>

    <section id="behandelingen" class="sectie">
        <div class="container behandelingen-inhoud">
            <div>
                <p class="label">Behandelingen</p>
                <h2>Hiervoor kunt u bij SmilePro terecht.</h2>
                <img
                    src="{{ asset('images/behandeling-microscoop.webp') }}"
                    alt="Tandarts behandelt een patiënt met behulp van een microscoop"
                    width="560"
                    height="560"
                    loading="lazy"
                    class="foto foto-behandeling"
                >
            </div>

            {{-- De provider bepaalt of er een melding is; de view laat alleen zien. --}}
            @if ($melding)
                <p class="melding" role="status">{{ $melding }}</p>
            @else
                <ul class="stippellijst">
                    @foreach ($behandelingen as $behandeling)
                        <li>
                            <h3>{{ $behandeling->naam }}</h3>
                            <p>{{ $behandeling->omschrijving }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section id="team" class="sectie sectie-wit">
        <div class="container team-inhoud">
            <div>
                <p class="label">Ons team</p>
                <h2>Wie u in de praktijk tegenkomt.</h2>

                <ul class="stippellijst team-lijst">
                    <li>
                        <h3>Drie tandartsen</h3>
                        <p>Doen de controles en voeren vullingen, wortelkanaalbehandelingen en orthodontie uit.</p>
                    </li>
                    <li>
                        <h3>Twee mondhygiënisten</h3>
                        <p>Reinigen uw gebit en geven advies over poetsen, flossen en ragers.</p>
                    </li>
                    <li>
                        <h3>Vier tandartsassistenten</h3>
                        <p>Assisteren bij behandelingen en helpen u aan de balie en met uw afspraken.</p>
                    </li>
                </ul>
            </div>

            <figure class="team-foto">
                <img
                    src="{{ asset('images/team-vanuit-de-stoel.webp') }}"
                    alt="Tandartsen en assistenten kijken lachend naar beneden, gezien vanuit de behandelstoel"
                    width="686"
                    height="1000"
                    loading="lazy"
                    class="foto"
                >
                <figcaption>Met de klok mee vanaf linksboven: Sanne, Noor, Lotte, Yara, Fatima en Eva.</figcaption>
            </figure>
        </div>
    </section>
@endsection
