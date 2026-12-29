<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('medische_dossiers')]
#[Fillable([
    'patient_id',
    'allergieen',
    'medische_gegevens',
    'medische_opmerkingen'
])]
class MedischDossier extends Model
{
    // Haalt het medisch dossier van een patiënt op.
    public static function getVanPatient(int $patientId): ?self
    {
        return self::where('patient_id', $patientId)->first();
    }
}