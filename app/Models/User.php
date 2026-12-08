<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Roles del personal administrativo, gestionados desde "Usuarios del personal".
     *
     * @var array<string, string>
     */
    public const STAFF_ROLE_LABELS = [
        'admin' => 'Administrador',
        'coordinador' => 'Coordinador',
        'cajero' => 'Cajero / Facturación',
        'secretaria' => 'Secretaria',
    ];

    /**
     * @var list<string>
     */
    public const STAFF_ROLES = ['admin', 'coordinador', 'cajero', 'secretaria'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /**
     * Estudiantes de los que el usuario es titular (parte 19 del plan de
     * mejoras).
     */
    public function heldStudents(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_account_holders')->withTimestamps();
    }

    /**
     * Idiomas del portal (parte 20 del plan de mejoras).
     *
     * @var array<string, string>
     */
    public const PORTAL_LOCALES = [
        'en' => 'English',
        'es' => 'Español',
    ];

    /**
     * Los estudiantes, teachers y titulares usan el portal, que está en
     * inglés salvo que elijan español. El personal administrativo trabaja
     * siempre en español.
     */
    public function usesPortal(): bool
    {
        return $this->hasAnyRole(['estudiante', 'profesor', 'titular'])
            && ! $this->hasAnyRole(['admin', 'coordinador', 'cajero', 'secretaria']);
    }

    public function preferredLocale(): string
    {
        return $this->usesPortal() ? ($this->locale ?? 'en') : 'es';
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'privacy_policy_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Si la institución publicó una política de tratamiento de datos más
     * reciente que la que aceptó el usuario, debe aceptarla antes de seguir
     * (parte 15.1 del plan de mejoras).
     */
    public function mustAcceptPrivacyPolicy(): bool
    {
        $version = InstitutionSetting::privacyPolicyVersion();

        return $version !== null
            && ($this->privacy_policy_accepted_at === null || $this->privacy_policy_accepted_at->lt($version));
    }

    /**
     * Los estudiantes no cambian su contraseña ni eliminan su cuenta: el
     * instituto administra sus credenciales.
     */
    public function managesOwnCredentials(): bool
    {
        return ! $this->hasRole('estudiante');
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }
}
