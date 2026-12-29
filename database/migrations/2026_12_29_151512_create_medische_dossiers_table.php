<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medische_dossiers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->unique()
                ->constrained('patienten')
                ->cascadeOnDelete();

            $table->text('allergieen')->nullable();
            $table->text('medische_gegevens')->nullable();
            $table->text('medische_opmerkingen')->nullable();

            $table->timestamps();
        });

        DB::table('patienten')->chunkById(100, function ($patienten) {
            foreach ($patienten as $patient) {
                DB::table('medische_dossiers')->insert([
                    'patient_id' => $patient->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medische_dossiers');
    }
};