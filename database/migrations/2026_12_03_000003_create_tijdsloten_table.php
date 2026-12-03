<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Eén regel = een blok van 30 minuten waarin een tandarts een afspraak kan aannemen.
        Schema::create('tijdsloten', function (Blueprint $table) {
            $table->id();
            // CASCADE: verdwijnt het account van de tandarts, dan ook zijn lege tijdsloten.
            // (Tijdsloten met een afspraak blijven beschermd door de FOREIGN KEY in afspraken.)
            $table->foreignId('tandarts_id')->constrained('users')->cascadeOnDelete();
            $table->date('datum');
            $table->time('begintijd');
            $table->time('eindtijd');
            $table->timestamps();

            // UNIQUE: een tandarts kan niet twee keer hetzelfde tijdslot hebben.
            $table->unique(['tandarts_id', 'datum', 'begintijd']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tijdsloten');
    }
};
