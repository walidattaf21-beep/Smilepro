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
}
