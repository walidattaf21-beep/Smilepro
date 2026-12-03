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
                    <a href="#behandelingen" class="knop knop-primair">Bekijk behandelingen</a>
                    <a href="#team" class="knop knop-secundair">Maak kennis met het team</a>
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

    <section id="behandelingen" class="sectie sectie-wit">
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

    <section id="team" class="sectie">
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
