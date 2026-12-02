<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('behandelingen', function (Blueprint $table) {
            $table->id();
            // UNIQUE: dezelfde behandeling mag maar één keer in de lijst staan.
            $table->string('naam', 100)->unique();
            $table->string('omschrijving', 255);
            // Uitzetten in plaats van verwijderen, zodat oude afspraken en facturen
            // later nog naar deze behandeling kunnen verwijzen.
            $table->boolean('is_actief')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('behandelingen');
    }
};
