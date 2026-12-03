<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patienten', function (Blueprint $table) {
            $table->id();
            // UNIQUE: één account hoort bij precies één patiënt.
            // CASCADE: wordt het account verwijderd, dan verdwijnen de persoonsgegevens ook (AVG).
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->date('geboortedatum');
            $table->string('telefoonnummer', 15);
            $table->string('adres', 255);
            $table->string('postcode', 7);
            $table->string('woonplaats', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patienten');
    }
};
