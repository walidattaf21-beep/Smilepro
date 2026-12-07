<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Op welke factuur een uitgevoerde behandeling staat. NULL = nog niet gefactureerd.
        Schema::table('uitgevoerde_behandelingen', function (Blueprint $table) {
            $table->foreignId('factuur_id')
                ->nullable()
                ->after('opmerking')
                ->constrained('facturen')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('uitgevoerde_behandelingen', function (Blueprint $table) {
            $table->dropConstrainedForeignId('factuur_id');
        });
    }
};
