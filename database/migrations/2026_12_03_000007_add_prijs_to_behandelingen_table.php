<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('behandelingen', function (Blueprint $table) {
            // DECIMAL in plaats van FLOAT: met geld wil je geen afrondingsfouten.
            $table->decimal('prijs', 8, 2)->default(0)->after('omschrijving');
        });
    }

    public function down(): void
    {
        Schema::table('behandelingen', function (Blueprint $table) {
            $table->dropColumn('prijs');
        });
    }
};
