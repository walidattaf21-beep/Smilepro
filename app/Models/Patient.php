<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Laravel zou zelf de tabel "patients" zoeken, daarom geven we de naam op.
#[Table('patienten')]
#[Fillable(['user_id', 'geboortedatum', 'telefoonnummer', 'adres', 'postcode', 'woonplaats'])]
class Patient extends Model
{
    /**
     * Maakt een account met de rol patiënt én de bijbehorende patiëntgegevens aan.
     * In één transactie: mislukt het tweede deel, dan wordt het eerste teruggedraaid,
     * zodat er nooit een account zonder patiëntgegevens in de database staat.
     */
    public static function registreer(array $account, array $persoonsgegevens): User
    {
        return DB::transaction(function () use ($account, $persoonsgegevens) {
            $gebruiker = new User($account);
            $gebruiker->rol = 'patient';
            $gebruiker->save();

            $persoonsgegevens['user_id'] = $gebruiker->id;
            Patient::create($persoonsgegevens);

            return $gebruiker;
        });
    }

    /**
     * De patiënten voor het overzicht (patiëntnummer, naam, geboortedatum, telefoon), op naam gesorteerd.
     * INNER JOIN users: de naam staat in users, de rest in patienten.
     */
    public static function getOverzicht(?string $zoekterm = null): array
    {
        // Zonder zoekterm: alle patiënten. Met zoekterm: naam bevat de term, of het patiëntnummer is precies de term.
        // De term gaat als parameter mee (geen SQL-injectie); % en _ worden ge-escaped zodat ze gewone tekens zijn.
        $naamBevat = $zoekterm === null ? null : '%' . addcslashes($zoekterm, '%_\\') . '%';

        return DB::select(
            'SELECT
                p.id,
                u.name AS naam,
                p.geboortedatum,
                p.telefoonnummer
            FROM patienten p
            INNER JOIN users u ON u.id = p.user_id
            WHERE ? IS NULL
                OR u.name LIKE ?
                OR p.id = ?
            ORDER BY u.name',
            [$zoekterm, $naamBevat, ctype_digit((string) $zoekterm) ? (int) $zoekterm : null]
        );
    }

    /**
     * De persoonsgegevens van één patiënt (uit patienten en users), of null als hij niet bestaat.
     */
    public static function getGegevens(int $patientId): ?object
    {
        return DB::selectOne(
            'SELECT
                p.id,
                u.name AS naam,
                u.email,
                p.geboortedatum,
                p.telefoonnummer,
                p.adres,
                p.postcode,
                p.woonplaats,
                p.created_at AS patient_sinds
            FROM patienten p
            INNER JOIN users u ON u.id = p.user_id
            WHERE p.id = ?',
            [$patientId]
        );
    }
}
