<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use App\Enums\Rol;
use App\Models\Concerns\SinBorrado;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Contracts\Permission;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'activo'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SinBorrado, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    /** Datos de tutor, si la cuenta es de un tutor. */
    public function tutor(): HasOne
    {
        return $this->hasOne(Tutor::class);
    }

    /** Datos de veterinario, si la cuenta es de un veterinario. Una persona puede tener las dos. */
    public function veterinario(): HasOne
    {
        return $this->hasOne(Veterinario::class);
    }

    /**
     * Tiene el rol veterinario y puede operar (matrícula validada, activo y con la cuenta activa).
     * Se calcula una sola vez por pedido.
     */
    public function esVeterinarioHabilitado(): bool
    {
        return once(fn () => $this->hasRole(Rol::Veterinario->value) && (bool) $this->veterinario?->estaHabilitado());
    }

    /**
     * Un veterinario sin matrícula validada (o suspendido, revocado o dado de baja) no puede operar:
     * los permisos que le da el rol veterinario no cuentan. Si además es tutor, conserva los de tutor.
     * Spatie consulta este método en todos lados: middleware permission:..., @can, $user->can(...) y policies.
     */
    protected function hasPermissionViaRole(Permission $permission): bool
    {
        $roles = $permission->roles;

        if ($this->hasRole(Rol::Veterinario->value) && ! $this->esVeterinarioHabilitado()) {
            $roles = $roles->where('name', '!=', Rol::Veterinario->value);
        }

        return $this->hasRole($roles);
    }

    /** Es el tutor actual de la mascota (mascotas.tutor_id lo mantiene la base con las titularidades). */
    public function esTitularDe(Mascota $mascota): bool
    {
        return $this->tutor !== null && (int) $mascota->tutor_id === (int) $this->tutor->id;
    }
}
