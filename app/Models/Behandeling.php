<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Laravel zou zelf de tabel "behandelings" zoeken, daarom geven we de naam op.
#[Table('behandelingen')]
#[Fillable(['naam', 'omschrijving', 'prijs', 'is_actief'])]
class Behandeling extends Model
{
    /**
     * Haalt alle behandelingen op die op de site getoond mogen worden.
     * De query zelf staat in de stored procedure sp_get_actieve_behandelingen.
     */
    public static function getActieveBehandelingen(): array
    {
        return DB::select('CALL sp_get_actieve_behandelingen()');
    }
}
