<section class="dashboard-paneel dashboard-blok behandeling-catalogus">

    <div class="catalogus-header">

        <div>

            <h2 class="blok-titel">
                Beschikbare behandelingen
            </h2>

            <p class="dashboard-intro">
                Bekijk en voeg behandelingen toe.
            </p>

        </div>

        <a
            href="{{ route('behandelingen.create') }}"
            class="knop knop-primair catalogus-toevoegen"
        >
            + Behandeling toevoegen
        </a>

    </div>

    {{-- Succesmelding --}}
    @if (session('succes'))

        <div class="catalogus-succes" role="status">
            {{ session('succes') }}
        </div>

    @endif

    @if ($catalogusMelding)

        <p class="melding" role="alert">
            {{ $catalogusMelding }}
        </p>

    @else

        <div class="tabel-wrapper">

            <table class="tabel">

                <thead>
                    <tr>
                        <th scope="col">Naam</th>
                        <th scope="col">Omschrijving</th>
                        <th scope="col">Prijs</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($catalogus as $item)

                        <tr>

                            <td data-label="Naam">
                                {{ $item->naam }}
                            </td>

                            <td data-label="Omschrijving">
                                {{ $item->omschrijving }}
                            </td>

                            <td data-label="Prijs">
                                &euro;
                                {{ number_format($item->prijs, 2, ',', '.') }}
                            </td>

                            <td data-label="Status">

                                @if ($item->is_actief)

                                    <span class="catalogus-status actief">
                                        Actief
                                    </span>

                                @else

                                    <span class="catalogus-status inactief">
                                        Inactief
                                    </span>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="4">
                                Er zijn nog geen behandelingen beschikbaar.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    @endif

</section>