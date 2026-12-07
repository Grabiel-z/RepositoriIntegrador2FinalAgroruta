<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class VerificarPrivacidad extends Command
{
    protected $signature = 'privacidad:verificar {--operacion : Exige configuración para datos reales}';

    protected $description = 'Impide habilitar datos reales sin configuración responsable; no certifica cumplimiento legal';

    public function handle(): int
    {
        if (! $this->option('operacion') && ! app()->environment('production') && config('privacidad.modo') !== 'operacion') {
            $this->info('Demostración: utilizar exclusivamente datos ficticios.');

            return self::SUCCESS;
        }
        $faltantes = [];
        if (config('privacidad.modo') !== 'operacion') {
            $faltantes[] = 'modo operacion';
        }
        foreach (['responsable', 'domicilio', 'contacto', 'proveedores'] as $campo) {
            $valor = (string) config('privacidad.'.$campo);
            if (trim($valor) === '' || preg_match('/CHANGE_ME|example\.(com|org)|pendiente/i', $valor)) {
                $faltantes[] = $campo;
            }
        }
        if (! config('privacidad.politicas_aprobadas')) {
            $faltantes[] = 'revisión y aprobación real de políticas';
        }
        if ($faltantes) {
            $this->error('Operación con datos reales bloqueada. Completa: '.implode(', ', $faltantes));

            return self::FAILURE;
        }
        $this->info('Configuración mínima presente. No sustituye inscripción, contratos, capacitación ni evaluación legal.');

        return self::SUCCESS;
    }
}
