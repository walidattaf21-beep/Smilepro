<?php

namespace Negatief;

use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 03 - Inloggen')]
class P03InloggenTest extends NegatiefTestCase
{
    #[TestDox('Unhappy flow 1: Fout wachtwoord of onbekend e-mailadres → "Het e-mailadres of het wachtwoord klopt niet."')]
    public function test_fout_wachtwoord(): void
    {
        $this->gebruiker('patient', 'Piet Test');

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => 'piet.test@test.nl', 'password' => 'fout-wachtwoord'])
            ->assertSessionHasErrors(['email' => 'Het e-mailadres of het wachtwoord klopt niet.'])
            ->assertSessionHasInput('email', 'piet.test@test.nl');

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => 'bestaat.niet@test.nl', 'password' => 'Welkom123'])
            ->assertSessionHasErrors(['email' => 'Het e-mailadres of het wachtwoord klopt niet.']);

        $this->assertGuest();
    }

    #[TestDox('Unhappy flow 2: Te veel inlogpogingen → "Te veel inlogpogingen. Probeer het over ... seconden opnieuw."')]
    public function test_te_veel_pogingen(): void
    {
        $this->gebruiker('patient', 'Piet Test');
        $fout = ['email' => 'piet.test@test.nl', 'password' => 'fout-wachtwoord'];

        for ($poging = 1; $poging <= 5; $poging++) {
            $this->from(route('login'))->post(route('login.store'), $fout);
        }

        // Ook met het goede wachtwoord: geblokkeerd
        $this->from(route('login'))
            ->post(route('login.store'), ['email' => 'piet.test@test.nl', 'password' => 'Welkom123'])
            ->assertSessionHasErrors('email');

        $melding = session('errors')->first('email');
        $this->assertMatchesRegularExpression('/^Te veel inlogpogingen\. Probeer het over \d+ seconden opnieuw\.$/', $melding);
        $this->assertGuest();
    }

    #[TestDox('Unhappy flow 3: Database niet bereikbaar → "Inloggen is op dit moment niet mogelijk. Probeer het later opnieuw."')]
    public function test_databasefout(): void
    {
        $this->gebruiker('patient', 'Piet Test');

        $this->zonderTabel('users', function () {
            $this->from(route('login'))
                ->post(route('login.store'), ['email' => 'piet.test@test.nl', 'password' => 'Welkom123'])
                ->assertSessionHas('fout', 'Inloggen is op dit moment niet mogelijk. Probeer het later opnieuw.');
        });

        $this->assertGuest();
    }
}
