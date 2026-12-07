<?php

namespace App\Models;

use App\Enums\RolUsuario;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property positive-int $id
 * @property RolUsuario $rol
 * @property string $estado_cuenta
 * @property CarbonInterface|null $suspendido_en
 * @property CarbonInterface|null $invitado_en
 * @property string $name
 * @property string $email
 * @property string|null $dni
 * @property string|null $telefono
 * @property string|null $unidad_productiva
 * @property string|null $distrito
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonInterface|null $privacidad_aceptada_en
 * @property CarbonInterface|null $privacidad_revocada_en
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'dni', 'telefono', 'unidad_productiva', 'distrito', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    protected $attributes = ['rol' => 'agricultor', 'estado_cuenta' => 'activo'];

    public function isActive(): bool
    {
        return $this->estado_cuenta === 'activo';
    }

    public function hasRole(RolUsuario $role): bool
    {
        return $this->rol === $role;
    }

    /** @return HasMany<SolicitudSoporte, $this> */
    public function casosAsignados(): HasMany
    {
        return $this->hasMany(SolicitudSoporte::class, 'asesor_id');
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rol' => RolUsuario::class,
            'suspendido_en' => 'datetime',
            'invitado_en' => 'datetime',
            'email_verified_at' => 'datetime',
            'privacidad_aceptada_en' => 'datetime',
            'privacidad_revocada_en' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Predio, $this>
     */
    public function predios(): HasMany
    {
        return $this->hasMany(Predio::class);
    }

    /** @return HasMany<SolicitudSoporte, $this> */
    public function solicitudesSoporte(): HasMany
    {
        return $this->hasMany(SolicitudSoporte::class, 'solicitante_id');
    }

    /**
     * @return HasOne<Predio, $this>
     */
    public function predio(): HasOne
    {
        return $this->hasOne(Predio::class)->latestOfMany();
    }

    /**
     * Organizaciones administradas por esta cuenta. En el MVP, una cuenta
     * gestiona el expediente común de su asociación o cooperativa.
     *
     * @return HasMany<OrganizacionProductora, $this>
     */
    public function organizacionesProductoras(): HasMany
    {
        return $this->hasMany(OrganizacionProductora::class);
    }
}
