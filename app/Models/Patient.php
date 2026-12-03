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
     * Alle patiënten met hun gegevens uit users en het aantal afspraken.
     * LEFT JOIN + COUNT: een patiënt zonder afspraken staat er ook in, met 0.
     */
    public static function getOverzicht(): array
    {
        return DB::select(
            'SELECT
                p.id,
                u.name AS naam,
                u.email,
                p.geboortedatum,
                p.telefoonnummer,
                p.woonplaats,
                COUNT(a.id) AS aantal_afspraken
            FROM patienten p
            INNER JOIN users u ON u.id = p.user_id
            LEFT JOIN afspraken a ON a.patient_id = p.id
            GROUP BY p.id, u.name, u.email, p.geboortedatum, p.telefoonnummer, p.woonplaats
            ORDER BY u.name'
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
