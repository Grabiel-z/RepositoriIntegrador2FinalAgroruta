<?php

namespace App\Console\Commands;

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CrearAgricultorPiloto extends Command
{
    protected $signature = 'agroruta:crear-agricultor {email} {--nombre=} {--dni=} {--telefono=}';

    protected $description = 'Provisiona manualmente a un agricultor para un piloto cerrado';

    public function handle(): int
    {
        if ($this->option('no-interaction')) {
            $this->error('Este comando requiere introducir una contraseña de forma oculta.');

            return self::FAILURE;
        }

        $datos = [
            'email' => (string) $this->argument('email'),
            'name' => $this->option('nombre') ?: $this->ask('Nombre del agricultor'),
            'dni' => $this->option('dni') ?: null,
            'telefono' => $this->option('telefono') ?: null,
            'password' => $this->secret('Contraseña temporal (mínimo 12 caracteres)'),
        ];

        $validador = Validator::make($datos, [
            'email' => ['required', 'email', 'unique:users,email'],
            'name' => ['required', 'string', 'max:255'],
            'dni' => ['nullable', 'string', 'max:12', 'unique:users,dni'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $usuario = new User($datos);
        $usuario->forceFill([
            'rol' => 'agricultor',
            'estado_cuenta' => 'activo',
            'invitado_en' => now(),
        ])->save();

        RegistroAuditoria::registrar(null, 'Agricultor provisionado para piloto cerrado', $usuario);
        $this->info('Agricultor creado para el piloto. Entrega la contraseña por un canal seguro.');

        return self::SUCCESS;
    }
}
