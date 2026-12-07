<?php

namespace Negatief;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestDox;

#[TestDox('PBI 06 - Registreren als patiënt')]
class P06RegistrerenTest extends NegatiefTestCase
{
    private function formulier(array $anders = []): array
    {
        return $anders + [
            'name' => 'Nieuwe Patient',
            'email' => 'nieuw@test.nl',
            'password' => 'Welkom123',
            'password_confirmation' => 'Welkom123',
            'geboortedatum' => '1995-03-15',
            'telefoonnummer' => '0612345678',
            'adres' => 'Teststraat 2',
            'postcode' => '1234 AB',
            'woonplaats' => 'Utrecht',
        ];
    }

    #[TestDox('Unhappy flow 1: E-mailadres hoort al bij een account → "Dit e-mailadres is al in gebruik."')]
    public function test_email_bestaat_al(): void
    {
        $this->gebruiker('patient', 'Piet Test');

        $this->from(route('registreren'))
            ->post(route('registreren.store'), $this->formulier(['email' => 'piet.test@test.nl']))
            ->assertSessionHasErrors(['email' => 'Dit e-mailadres is al in gebruik.']);

        $this->assertSame(1, DB::table('users')->where('email', 'piet.test@test.nl')->count());
        $this->assertSame(0, DB::table('patienten')->count());
    }

    #[TestDox('Unhappy flow 2: Geboortedatum in de toekomst → "Uw geboortedatum moet in het verleden liggen."')]
    public function test_geboortedatum_in_toekomst(): void
    {
        $this->from(route('registreren'))
            ->post(route('registreren.store'), $this->formulier(['geboortedatum' => '2027-01-01']))
            ->assertSessionHasErrors(['geboortedatum' => 'Uw geboortedatum moet in het verleden liggen.'])
            ->assertSessionHasInput('name', 'Nieuwe Patient');

        $this->assertSame(0, DB::table('users')->count());
    }

    #[TestDox('Unhappy flow 3: Opslaan mislukt halverwege → "Uw account kon niet worden aangemaakt. Probeer het later opnieuw." en geen account zonder patiëntgegevens')]
    public function test_opslaan_mislukt_halverwege(): void
    {
        $this->zonderTabel('patienten', function () {
            $this->from(route('registreren'))
                ->post(route('registreren.store'), $this->formulier())
                ->assertSessionHas('fout', 'Uw account kon niet worden aangemaakt. Probeer het later opnieuw.');
        });

        // De transactie is teruggedraaid: ook het account is niet opgeslagen
        $this->assertSame(0, DB::table('users')->where('email', 'nieuw@test.nl')->count());
        $this->assertGuest();
    }
}
