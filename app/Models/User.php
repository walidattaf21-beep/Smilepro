<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// 'rol' staat bewust niet in Fillable: zo kan niemand zichzelf via een formulier tandarts of assistent maken.
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;

    // Hoe de rollen op het scherm heten
    private const ROLNAMEN = [
        'patient' => 'Patiënt',
        'tandarts' => 'Tandarts',
        'assistent' => 'Assistent',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Klopt de rol van deze gebruiker met één van de opgegeven rollen?
     * Bijvoorbeeld: $gebruiker->heeftRol('tandarts', 'assistent').
     */
    public function heeftRol(string ...$rollen): bool
    {
        return in_array($this->rol, $rollen, true);
    }

    public function getRolNaam(): string
    {
        return self::ROLNAMEN[$this->rol] ?? 'Onbekend';
    }

    /**
     * De patiëntgegevens bij dit account (alleen bij de rol patiënt).
     * Gebruik: $gebruiker->patient->id
     */
    public function patient(): HasOne
    {
        return $this->hasOne(Patient::class);
    }
}
