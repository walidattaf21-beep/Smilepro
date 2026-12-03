<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facturen', function (Blueprint $table) {
            $table->id();
            // UNIQUE: een factuurnummer (bijvoorbeeld F2026-0001) mag maar één keer bestaan.
            $table->string('factuurnummer', 12)->unique();
            // RESTRICT: een patiënt met facturen kan niet verwijderd worden (de boekhouding moet bewaard blijven).
            $table->foreignId('patient_id')->constrained('patienten')->restrictOnDelete();
            $table->date('factuurdatum');
            $table->date('vervaldatum');
            $table->decimal('totaalbedrag', 8, 2);
            $table->enum('status', ['open', 'betaald'])->default('open');
            $table->timestamps();
        });

        // CHECK: de database weigert een factuur die vervalt vóór de factuurdatum of een negatief bedrag heeft.
        DB::statement('ALTER TABLE facturen ADD CONSTRAINT chk_facturen_vervaldatum CHECK (vervaldatum >= factuurdatum)');
        DB::statement('ALTER TABLE facturen ADD CONSTRAINT chk_facturen_totaalbedrag CHECK (totaalbedrag >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('facturen');
    }
};
