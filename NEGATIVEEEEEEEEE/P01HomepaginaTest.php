<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 01 - Homepagina maken')]
class P01HomepaginaTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Niet-actieve behandeling wordt niet getoond')]
    public function test_niet_actieve_behandeling(): void
    {
        $this->behandeling('Controle');
        $this->behandeling('Bleken', actief: false);

        $this->get(route('home'))
            ->assertSee('Controle')
            ->assertDontSee('Bleken');
    }

    #[TestDox('Unhappy flow 2: Geen behandelingen beschikbaar → "Er staan op dit moment geen behandelingen online."')]
    public function test_geen_behandelingen(): void
    {
        $this->get(route('home'))
            ->assertSee('Er staan op dit moment geen behandelingen online.');
    }

    #[TestDox('Unhappy flow 3: Database niet bereikbaar → "De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw."')]
    public function test_databasefout(): void
    {
        $this->zonderTabel('behandelingen', function () {
            $this->get(route('home'))
                ->assertOk()
                ->assertSee('De behandelingen kunnen op dit moment niet worden geladen. Probeer het later opnieuw.');
        });
    }
}
