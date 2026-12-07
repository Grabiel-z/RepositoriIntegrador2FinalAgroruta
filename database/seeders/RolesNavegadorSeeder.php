<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class RolesNavegadorSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        foreach (['admin1' => 'administrador', 'admin2' => 'administrador', 'asesor1' => 'asesor', 'asesor2' => 'asesor', 'agricultor1' => 'agricultor', 'agricultor2' => 'agricultor', 'agricultor3' => 'agricultor'] as $nombre => $rol) {
            $usuario = User::firstOrNew(['email' => $nombre.'@roles.agroruta.test']);
            if ($usuario->exists) {
                continue;
            }
            $usuario->fill(['name' => 'QA '.ucfirst($nombre), 'password' => 'password']);
            $usuario->forceFill(['rol' => $rol, 'estado_cuenta' => 'activo'])->save();
        }
    }
}
