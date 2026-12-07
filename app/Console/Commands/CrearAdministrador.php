<?php

namespace App\Console\Commands;

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CrearAdministrador extends Command
{
    protected $signature = 'agroruta:crear-administrador {email} {--nombre=}';

    protected $description = 'Crea una cuenta administrativa nueva sin modificar agricultores ni publicar credenciales';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        if ($this->option('no-interaction')) {
            $this->error('Este comando necesita introducir una contraseña de forma oculta.');

            return self::FAILURE;
        }
        $nombre = $this->option('nombre') ?: $this->ask('Nombre del administrador');
        $password = $this->secret('Contraseña (mínimo 12 caracteres)');
        $validador = Validator::make(['email' => $email, 'name' => $nombre, 'password' => $password], ['email' => ['required', 'email', 'unique:users,email'], 'name' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', 'min:12']]);
        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        $usuario = new User(['name' => $nombre, 'email' => $email, 'password' => $password]);
        $usuario->forceFill(['rol' => 'administrador', 'estado_cuenta' => 'activo'])->save();
        RegistroAuditoria::registrar($usuario, 'Administrador provisionado', $usuario);
        $this->info('Administrador creado. No se modificó ninguna cuenta existente.');

        return self::SUCCESS;
    }
}
