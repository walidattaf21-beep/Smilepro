<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

#[Table('behandelingen')]
#[Fillable([
    'naam',
    'omschrijving',
    'prijs',
    'is_actief'
])]
class Behandeling extends Model
{
    /**
     * Haalt alle actieve behandelingen op.
     */
    public static function getActieveBehandelingen(): array
    {
        return DB::select('CALL sp_get_actieve_behandelingen()');
    }

    /**
     * Haalt alle beschikbare behandelingen op voor het overzicht.
     */
    public static function getCatalogus(): array
    {
        return DB::select(
            'SELECT
                id,
                naam,
                omschrijving,
                prijs,
                is_actief
            FROM behandelingen
            ORDER BY naam'
        );
    }
}