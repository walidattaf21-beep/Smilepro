<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_factuur_aanmaken');

        // Maakt één factuur voor alle nog niet gefactureerde behandelingen van een patiënt.
        // Alles gebeurt in één transactie: gaat er iets mis, dan wordt niets opgeslagen (ROLLBACK).
        DB::unprepared("
            CREATE PROCEDURE sp_factuur_aanmaken(
                IN p_patient_id BIGINT UNSIGNED,
                IN p_factuurdatum DATE,
                IN p_betaaltermijn INT
            )
            BEGIN
                DECLARE v_aantal INT;
                DECLARE v_volgnummer INT;
                DECLARE v_factuur_id BIGINT UNSIGNED;

                -- Bij elke fout: alles terugdraaien en de fout doorgeven aan Laravel
                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                START TRANSACTION;

                -- FOR UPDATE: de behandelingen worden vergrendeld, zodat twee assistenten
                -- ze niet tegelijk op twee facturen kunnen zetten
                SELECT COUNT(*) INTO v_aantal
                FROM uitgevoerde_behandelingen ub
                INNER JOIN afspraken a ON a.id = ub.afspraak_id
                WHERE a.patient_id = p_patient_id
                    AND ub.factuur_id IS NULL
                FOR UPDATE;

                IF v_aantal = 0 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Geen behandelingen om te factureren.';
                END IF;

                -- Volgnummer per jaar: F2026-0001, F2026-0002, ...
                -- Kiezen twee facturen toch hetzelfde nummer, dan weigert de UNIQUE op factuurnummer.
                SELECT COUNT(*) + 1 INTO v_volgnummer
                FROM facturen
                WHERE YEAR(factuurdatum) = YEAR(p_factuurdatum);

                INSERT INTO facturen (factuurnummer, patient_id, factuurdatum, vervaldatum, totaalbedrag, status, created_at, updated_at)
                VALUES (
                    CONCAT('F', YEAR(p_factuurdatum), '-', LPAD(v_volgnummer, 4, '0')),
                    p_patient_id,
                    p_factuurdatum,
                    DATE_ADD(p_factuurdatum, INTERVAL p_betaaltermijn DAY),
                    0,
                    'open',
                    NOW(),
                    NOW()
                );

                SET v_factuur_id = LAST_INSERT_ID();

                -- De behandelingen aan de factuur koppelen
                UPDATE uitgevoerde_behandelingen ub
                INNER JOIN afspraken a ON a.id = ub.afspraak_id
                SET ub.factuur_id = v_factuur_id
                WHERE a.patient_id = p_patient_id
                    AND ub.factuur_id IS NULL;

                -- Het totaal is de som van de prijzen die bij de behandelingen zijn opgeslagen
                UPDATE facturen
                SET totaalbedrag = (
                    SELECT SUM(prijs) FROM uitgevoerde_behandelingen WHERE factuur_id = v_factuur_id
                )
                WHERE id = v_factuur_id;

                COMMIT;

                SELECT id, factuurnummer, totaalbedrag, vervaldatum, v_aantal AS aantal_behandelingen
                FROM facturen
                WHERE id = v_factuur_id;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_factuur_aanmaken');
    }
};
