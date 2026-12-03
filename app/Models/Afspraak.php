<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Laravel zou zelf de tabel "afspraaks" zoeken, daarom geven we de naam op.
#[Table('afspraken')]
#[Fillable(['patient_id', 'tijdslot_id', 'behandeling_id'])]
class Afspraak extends Model
{
    /**
     * Heeft deze patiënt op deze dag en begintijd al een afspraak (bij welke tandarts dan ook)?
     */
    public static function heeftPatientAfspraakOp(int $patientId, string $datum, string $begintijd): bool
    {
        $resultaat = DB::selectOne(
            'SELECT COUNT(*) AS aantal
            FROM afspraken a
            INNER JOIN tijdsloten t ON t.id = a.tijdslot_id
            WHERE a.patient_id = ?
                AND t.datum = ?
                AND t.begintijd = ?',
            [$patientId, $datum, $begintijd]
        );

        return $resultaat->aantal > 0;
    }

    /**
     * De afspraken van een patiënt die nog niet voorbij zijn, met tijd, tandarts en behandeling.
     * Drie JOINs: het tijdslot (wanneer), de tandarts (bij wie) en de behandeling (wat).
     */
    public static function getKomendeAfsprakenVanPatient(int $patientId, Carbon $nu): array
    {
        return DB::select(
            "SELECT
                a.id,
                t.datum,
                TIME_FORMAT(t.begintijd, '%H:%i') AS begintijd,
                TIME_FORMAT(t.eindtijd, '%H:%i') AS eindtijd,
                u.name AS tandarts,
                b.naam AS behandeling
            FROM afspraken a
            INNER JOIN tijdsloten t ON t.id = a.tijdslot_id
            INNER JOIN users u ON u.id = t.tandarts_id
            INNER JOIN behandelingen b ON b.id = a.behandeling_id
            WHERE a.patient_id = ?
                AND (t.datum > ? OR (t.datum = ? AND t.eindtijd > ?))
            ORDER BY t.datum, t.begintijd",
            [$patientId, $nu->format('Y-m-d'), $nu->format('Y-m-d'), $nu->format('H:i:s')]
        );
    }
}
