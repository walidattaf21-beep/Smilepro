<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Laravel zou zelf de tabel "patients" zoeken, daarom geven we de naam op.
#[Table('patienten')]
#[Fillable(['user_id', 'geboortedatum', 'telefoonnummer', 'adres', 'postcode', 'woonplaats'])]
class Patient extends Model
{
    /**
     * Maakt een account met de rol patiënt én de bijbehorende patiëntgegevens aan.
     * In één transactie: mislukt het tweede deel, dan wordt het eerste teruggedraaid,
     * zodat er nooit een account zonder patiëntgegevens in de database staat.
     */
    public static function registreer(array $account, array $persoonsgegevens): User
    {
        return DB::transaction(function () use ($account, $persoonsgegevens) {
            $gebruiker = new User($account);
            $gebruiker->rol = 'patient';
            $gebruiker->save();

            $persoonsgegevens['user_id'] = $gebruiker->id;
            Patient::create($persoonsgegevens);

            return $gebruiker;
        });
    }
}
