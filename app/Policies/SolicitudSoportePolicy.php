<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\SolicitudSoporte;
use App\Models\User;

class SolicitudSoportePolicy
{
    public function view(User $user, SolicitudSoporte $caso): bool
    {
        return $user->isActive() && match ($user->rol) {
            RolUsuario::Administrador => true,
            RolUsuario::Agricultor => $caso->solicitante_id === $user->id,
            RolUsuario::Asesor => $caso->asesor_id === $user->id && $caso->solicitante?->isActive() === true,
        };
    }

    public function respond(User $user, SolicitudSoporte $caso): bool
    {
        return $this->view($user, $caso) && ! $user->hasRole(RolUsuario::Administrador) && $caso->abierta() && $caso->solicitante?->isActive() === true;
    }

    public function share(User $user, SolicitudSoporte $caso): bool
    {
        return $user->hasRole(RolUsuario::Agricultor) && $this->respond($user, $caso);
    }

    public function download(User $user, SolicitudSoporte $caso): bool
    {
        return $user->hasRole(RolUsuario::Asesor) && $this->respond($user, $caso);
    }
}
