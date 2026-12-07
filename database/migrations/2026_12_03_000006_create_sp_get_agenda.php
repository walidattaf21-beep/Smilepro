<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_get_agenda');

        // Alle tijdsloten van één tandarts tussen twee datums. LEFT JOIN: een vrij tijdslot
        // komt ook mee, alleen zijn de kolommen van de afspraak, patiënt en behandeling dan NULL.
        DB::unprepared("
            CREATE PROCEDURE sp_get_agenda(IN p_tandarts_id BIGINT UNSIGNED, IN p_van DATE, IN p_tot DATE)
            BEGIN
                SELECT
                    t.id AS tijdslot_id,
                    t.datum,
                    TIME_FORMAT(t.begintijd, '%H:%i') AS begintijd,
                    TIME_FORMAT(t.eindtijd, '%H:%i') AS eindtijd,
                    a.id AS afspraak_id,
                    p.id AS patient_id,
                    pu.name AS patient,
                    b.naam AS behandeling
                FROM tijdsloten t
                LEFT JOIN afspraken a ON a.tijdslot_id = t.id
                LEFT JOIN patienten p ON p.id = a.patient_id
                LEFT JOIN users pu ON pu.id = p.user_id
                LEFT JOIN behandelingen b ON b.id = a.behandeling_id
                WHERE t.tandarts_id = p_tandarts_id
                    AND t.datum BETWEEN p_van AND p_tot
                ORDER BY t.datum, t.begintijd;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_get_agenda');
    }
};
