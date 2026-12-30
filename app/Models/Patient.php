<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

#[Table('patienten')]
#[Fillable([
    'user_id',
    'geboortedatum',
    'telefoonnummer',
    'adres',
    'postcode',
    'woonplaats'
])]
class Patient extends Model
{
    /**
     * Registreert een patiënt met een account,
     * persoonsgegevens en een medisch dossier.
     */
    public static function registreer(
        array $account,
        array $persoonsgegevens
    ): User {
        return DB::transaction(function () use ($account, $persoonsgegevens) {

            $gebruiker = new User($account);
            $gebruiker->rol = 'patient';
            $gebruiker->save();

            $persoonsgegevens['user_id'] = $gebruiker->id;

            $patient = Patient::create($persoonsgegevens);

            // Maak automatisch een medisch dossier aan.
            MedischDossier::create([
                'patient_id' => $patient->id,
            ]);

            return $gebruiker;
        });
    }

    /**
     * Haalt patiënten op voor het patiëntenoverzicht.
     */
    public static function getOverzicht(
        ?string $zoekterm = null
    ): array {
        $naamBevat = $zoekterm === null
            ? null
            : '%' . addcslashes($zoekterm, '%_\\') . '%';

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
            [
                $zoekterm,
                $naamBevat,
                ctype_digit((string) $zoekterm)
                    ? (int) $zoekterm
                    : null,
            ]
        );
    }

    /**
     * Haalt de persoonsgegevens van één patiënt op.
     * Geeft null terug als de patiënt niet bestaat.
     */
    public static function getGegevens(int $patientId): ?object
    {
        return DB::selectOne(
            'SELECT
                p.id,
                p.user_id,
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

    /**
     * Wijzigt het account en de persoonsgegevens
     * binnen één database-transactie.
     */
    public static function wijzig(
        int $patientId,
        array $account,
        array $persoonsgegevens
    ): void {

        DB::transaction(function () use (
            $patientId,
            $account,
            $persoonsgegevens
        ) {

            // Haal de patiënt op.
            $patient = self::query()
                ->lockForUpdate()
                ->findOrFail($patientId);

            // Haal het bijbehorende patiëntaccount op.
            $gebruiker = User::query()
                ->where('rol', 'patient')
                ->lockForUpdate()
                ->findOrFail($patient->user_id);

            // Wijzig gegevens in users.
            $gebruiker->name = $account['name'];
            $gebruiker->email = $account['email'];

            // Reset de verificatie als het e-mailadres verandert.
            if ($gebruiker->isDirty('email')) {
                $gebruiker->email_verified_at = null;
            }

            $gebruiker->save();

            // Wijzig gegevens in patienten.
            $patient->update([
                'geboortedatum' => $persoonsgegevens['geboortedatum'],
                'telefoonnummer' => $persoonsgegevens['telefoonnummer'],
                'adres' => $persoonsgegevens['adres'],
                'postcode' => $persoonsgegevens['postcode'],
                'woonplaats' => $persoonsgegevens['woonplaats'],
            ]);

        });
    }
}