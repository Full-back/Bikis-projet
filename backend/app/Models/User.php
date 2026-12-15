<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'date_naissance',
        'password',
    ];

    /** Valeurs par défaut en mémoire (identiques à la base) : un compte neuf est actif et client */
    protected $attributes = [
        'actif' => true,
        'role'  => 'client',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'date_naissance' => 'date',
            'actif' => 'boolean',
            'permissions' => 'array',
            'derniere_connexion' => 'datetime',
            'supprime_le' => 'datetime',
        ];
    }

    // "role", "pharmacie_id", "actif" et "permissions" ne sont PAS dans $fillable :
    // impossible de changer de rôle en s'inscrivant ou en modifiant son profil.

    public const ROLES = [
        'client'     => 'Client',
        'pharmacien' => 'Pharmacien',
        'admin'      => 'Administrateur',
    ];

    /** Autorisations attribuables à un administrateur ("*" = toutes, super-administrateur) */
    public const PERMISSIONS = [
        'pharmacies'   => 'Gérer les pharmacies (activer, suspendre, superviser)',
        'utilisateurs' => 'Gérer les utilisateurs (suspendre, réactiver)',
        'roles'        => 'Gérer les rôles et les autorisations',
        'medicaments'  => 'Valider les médicaments proposés par les pharmacies',
        'activites'    => 'Consulter les activités de la plateforme',
        'statistiques' => 'Consulter les statistiques',
        'parametres'   => 'Gérer les paramètres généraux',
    ];

    public function pharmacie(): BelongsTo
    {
        return $this->belongsTo(Pharmacie::class);
    }

    public function estPharmacien(): bool
    {
        return $this->role === 'pharmacien' && $this->pharmacie_id !== null;
    }

    public function estAdmin(): bool
    {
        return $this->role === 'admin' && $this->actif;
    }

    public function estSuperAdmin(): bool
    {
        return $this->estAdmin() && in_array('*', $this->permissions ?? [], true);
    }

    public function aPermission(string $permission): bool
    {
        return $this->estAdmin()
            && (in_array('*', $this->permissions ?? [], true) || in_array($permission, $this->permissions ?? [], true));
    }

    /** Liste effective des autorisations (pour le front) */
    public function permissionsEffectives(): array
    {
        if (! $this->estAdmin()) {
            return [];
        }

        return $this->estSuperAdmin() ? array_keys(self::PERMISSIONS) : array_values(array_intersect($this->permissions ?? [], array_keys(self::PERMISSIONS)));
    }

    /** Déconnecte le compte partout (supprime tous ses jetons) */
    public function deconnecterPartout(): void
    {
        $this->tokens()->delete();
    }
}
