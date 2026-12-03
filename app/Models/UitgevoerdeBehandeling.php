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
}
