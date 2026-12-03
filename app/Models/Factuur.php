<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Laravel zou zelf de tabel "factuurs" zoeken, daarom geven we de naam op.
#[Table('facturen')]
class Factuur extends Model
{
    /**
     * Maakt een factuur voor alle nog niet gefactureerde behandelingen van een patiënt.
     * Het werk gebeurt in de stored procedure sp_factuur_aanmaken (in één transactie).
     * Geeft de nieuwe factuur terug: id, factuurnummer, totaalbedrag, vervaldatum, aantal_behandelingen.
     */
    public static function maakAan(int $patientId, Carbon $factuurdatum): object
    {
        return DB::selectOne('CALL sp_factuur_aanmaken(?, ?, ?)', [
            $patientId,
            $factuurdatum->toDateString(),
            config('praktijk.betaaltermijn_dagen'),
        ]);
    }

    /**
     * Alle facturen die nog niet betaald zijn, met de patiënt en het aantal behandelingen.
     * De factuur die het eerst vervalt staat bovenaan.
     */
    public static function getOpenstaande(): array
    {
        return DB::select(
            "SELECT
                f.id,
                f.factuurnummer,
                f.factuurdatum,
                f.vervaldatum,
                f.totaalbedrag,
                p.id AS patient_id,
                u.name AS patient,
                COUNT(ub.id) AS aantal_behandelingen
            FROM facturen f
            INNER JOIN patienten p ON p.id = f.patient_id
            INNER JOIN users u ON u.id = p.user_id
            LEFT JOIN uitgevoerde_behandelingen ub ON ub.factuur_id = f.id
            WHERE f.status = 'open'
            GROUP BY f.id, f.factuurnummer, f.factuurdatum, f.vervaldatum, f.totaalbedrag, p.id, u.name
            ORDER BY f.vervaldatum, f.factuurnummer"
        );
    }

    /**
     * Alle facturen van één patiënt, nieuwste eerst, met het aantal behandelingen per factuur.
     */
    public static function getVanPatient(int $patientId): array
    {
        return DB::select(
            'SELECT
                f.id,
                f.factuurnummer,
                f.factuurdatum,
                f.vervaldatum,
                f.totaalbedrag,
                f.status,
                COUNT(ub.id) AS aantal_behandelingen
            FROM facturen f
            LEFT JOIN uitgevoerde_behandelingen ub ON ub.factuur_id = f.id
            WHERE f.patient_id = ?
            GROUP BY f.id, f.factuurnummer, f.factuurdatum, f.vervaldatum, f.totaalbedrag, f.status
            ORDER BY f.factuurdatum DESC, f.factuurnummer DESC',
            [$patientId]
        );
    }
}
