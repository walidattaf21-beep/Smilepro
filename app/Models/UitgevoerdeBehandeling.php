<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Laravel zou zelf de tabel "uitgevoerde_behandelings" zoeken, daarom geven we de naam op.
#[Table('uitgevoerde_behandelingen')]
#[Fillable(['afspraak_id', 'behandeling_id', 'prijs', 'opmerking'])]
class UitgevoerdeBehandeling extends Model
{
    /**
     * De behandelingen die al bij één afspraak zijn geregistreerd, met de naam van de behandeling.
     */
    public static function getVanAfspraak(int $afspraakId): array
    {
        return DB::select(
            'SELECT ub.id, b.naam AS behandeling, ub.prijs, ub.opmerking
            FROM uitgevoerde_behandelingen ub
            INNER JOIN behandelingen b ON b.id = ub.behandeling_id
            WHERE ub.afspraak_id = ?
            ORDER BY ub.created_at',
            [$afspraakId]
        );
    }

    /**
     * Het behandeldossier van één patiënt: alle uitgevoerde behandelingen met datum, tandarts en opmerking.
     */
    public static function getDossierVanPatient(int $patientId): array
    {
        return DB::select(
            'SELECT
                ub.id,
                t.datum,
                b.naam AS behandeling,
                u.name AS tandarts,
                ub.opmerking
            FROM uitgevoerde_behandelingen ub
            INNER JOIN afspraken a ON a.id = ub.afspraak_id
            INNER JOIN tijdsloten t ON t.id = a.tijdslot_id
            INNER JOIN users u ON u.id = t.tandarts_id
            INNER JOIN behandelingen b ON b.id = ub.behandeling_id
            WHERE a.patient_id = ?
            ORDER BY t.datum DESC, ub.created_at DESC',
            [$patientId]
        );
    }

    /**
     * Per patiënt: hoeveel behandelingen nog niet gefactureerd zijn en wat ze samen kosten.
     */
    public static function getTeFactureren(): array
    {
        return DB::select(
            'SELECT
                p.id AS patient_id,
                u.name AS patient,
                COUNT(ub.id) AS aantal_behandelingen,
                SUM(ub.prijs) AS totaalbedrag,
                MIN(t.datum) AS eerste_datum,
                MAX(t.datum) AS laatste_datum
            FROM uitgevoerde_behandelingen ub
            INNER JOIN afspraken a ON a.id = ub.afspraak_id
            INNER JOIN tijdsloten t ON t.id = a.tijdslot_id
            INNER JOIN patienten p ON p.id = a.patient_id
            INNER JOIN users u ON u.id = p.user_id
            WHERE ub.factuur_id IS NULL
            GROUP BY p.id, u.name
            ORDER BY u.name'
        );
    }

    /**
     * Alle uitgevoerde behandelingen, nieuwste eerst, met patiënt, tandarts en (als die er is) de factuur.
     */
    public static function getOverzicht(): array
    {
        return DB::select(
            'SELECT
                ub.id,
                t.datum,
                p.id AS patient_id,
                pu.name AS patient,
                tu.name AS tandarts,
                b.naam AS behandeling,
                ub.prijs,
                f.factuurnummer
            FROM uitgevoerde_behandelingen ub
            INNER JOIN afspraken a ON a.id = ub.afspraak_id
            INNER JOIN tijdsloten t ON t.id = a.tijdslot_id
            INNER JOIN patienten p ON p.id = a.patient_id
            INNER JOIN users pu ON pu.id = p.user_id
            INNER JOIN users tu ON tu.id = t.tandarts_id
            INNER JOIN behandelingen b ON b.id = ub.behandeling_id
            LEFT JOIN facturen f ON f.id = ub.factuur_id
            ORDER BY t.datum DESC, t.begintijd DESC, b.naam'
        );
    }
}
