<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_get_actieve_behandelingen');

        // Alleen actieve behandelingen, zodat de praktijk een behandeling van de
        // site kan halen zonder hem te verwijderen.
        DB::unprepared('
            CREATE PROCEDURE sp_get_actieve_behandelingen()
            BEGIN
                SELECT id, naam, omschrijving
                FROM behandelingen
                WHERE is_actief = 1
                ORDER BY naam;
            END
        ');
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_get_actieve_behandelingen');
    }
};
