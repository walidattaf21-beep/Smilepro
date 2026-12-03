<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_get_vrije_tijdsloten');

        // Vrij = er hangt nog geen afspraak aan het tijdslot (LEFT JOIN + a.id IS NULL)
        // en het tijdslot ligt na het moment dat PHP meegeeft (p_datum + p_tijd = nu).
        DB::unprepared("
            CREATE PROCEDURE sp_get_vrije_tijdsloten(IN p_datum DATE, IN p_tijd TIME)
            BEGIN
                SELECT
                    t.id,
                    t.datum,
                    TIME_FORMAT(t.begintijd, '%H:%i') AS begintijd,
                    TIME_FORMAT(t.eindtijd, '%H:%i') AS eindtijd,
                    u.name AS tandarts
                FROM tijdsloten t
                INNER JOIN users u ON u.id = t.tandarts_id
                LEFT JOIN afspraken a ON a.tijdslot_id = t.id
                WHERE a.id IS NULL
                    AND (t.datum > p_datum OR (t.datum = p_datum AND t.begintijd > p_tijd))
                ORDER BY t.datum, t.begintijd, u.name;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_get_vrije_tijdsloten');
    }
};
