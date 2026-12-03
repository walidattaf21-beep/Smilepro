<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Laravel zou zelf de tabel "tijdslots" zoeken, daarom geven we de naam op.
#[Table('tijdsloten')]
#[Fillable(['tandarts_id', 'datum', 'begintijd', 'eindtijd'])]
class Tijdslot extends Model
{
    /**
     * Heeft deze tandarts op deze dag al een tijdslot dat (deels) tussen begin en eind valt?
     * Twee blokken overlappen als het ene begint vóór het andere eindigt, en andersom.
     */
    public static function heeftOverlap(int $tandartsId, string $datum, string $begintijd, string $eindtijd): bool
    {
        $resultaat = DB::selectOne(
            'SELECT COUNT(*) AS aantal
            FROM tijdsloten
            WHERE tandarts_id = ?
                AND datum = ?
                AND begintijd < ?
                AND eindtijd > ?',
            [$tandartsId, $datum, $eindtijd, $begintijd]
        );

        return $resultaat->aantal > 0;
    }

    /**
     * Slaat alle tijdsloten van één beschikbaarheid in één keer op.
     * In een transactie: lukt één tijdslot niet, dan wordt er niets opgeslagen.
     */
    public static function voegToe(array $tijdsloten): void
    {
        DB::transaction(function () use ($tijdsloten) {
            foreach ($tijdsloten as $tijdslot) {
                Tijdslot::create($tijdslot);
            }
        });
    }
}
