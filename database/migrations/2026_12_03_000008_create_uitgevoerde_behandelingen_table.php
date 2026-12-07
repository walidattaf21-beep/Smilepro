<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Wat de tandarts echt heeft gedaan bij een afspraak. Dit is ook het medisch dossier van de patiënt
        // en later de basis voor de factuur.
        Schema::create('uitgevoerde_behandelingen', function (Blueprint $table) {
            $table->id();
            // RESTRICT: een afspraak of behandeling die al is uitgevoerd, kan niet meer verwijderd worden.
            $table->foreignId('afspraak_id')->constrained('afspraken')->restrictOnDelete();
            $table->foreignId('behandeling_id')->constrained('behandelingen')->restrictOnDelete();
            // De prijs op het moment van de behandeling. Verandert de prijs later, dan klopt de factuur nog steeds.
            $table->decimal('prijs', 8, 2);
            $table->string('opmerking', 1000)->nullable();
            $table->timestamps();

            // UNIQUE: dezelfde behandeling kan niet twee keer bij dezelfde afspraak geregistreerd worden.
            $table->unique(['afspraak_id', 'behandeling_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uitgevoerde_behandelingen');
    }
};
