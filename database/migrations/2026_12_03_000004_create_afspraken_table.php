<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('afspraken', function (Blueprint $table) {
            $table->id();
            // RESTRICT: een patiënt, tijdslot of behandeling met afspraken kan niet zomaar verwijderd worden.
            $table->foreignId('patient_id')->constrained('patienten')->restrictOnDelete();
            // UNIQUE: één tijdslot kan maar één afspraak hebben. Zo zijn dubbele boekingen onmogelijk.
            $table->foreignId('tijdslot_id')->unique()->constrained('tijdsloten')->restrictOnDelete();
            $table->foreignId('behandeling_id')->constrained('behandelingen')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('afspraken');
    }
};
