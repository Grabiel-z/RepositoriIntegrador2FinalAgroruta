<?php

namespace App\Services\Seguimiento;

use Illuminate\Support\Facades\DB;

class AvisosVigencia
{
    public function invalidarUsuario(int $usuarioId): void
    {
        $avisos = DB::table('alertas_documentales')->where('user_id', $usuarioId);
        DB::table('notifications')->whereIn('id', (clone $avisos)->select('notificacion_id'))->delete();
        $avisos->delete();
    }

    public function invalidarDocumento(string $referencia): void
    {
        $notificaciones = DB::table('notifications')->where('type', 'seguimiento')->where('data->referencia', $referencia);
        DB::table('alertas_documentales')->whereIn('notificacion_id', (clone $notificaciones)->select('id'))->delete();
        $notificaciones->delete();
    }

    public function invalidarTodos(): void
    {
        DB::table('notifications')->where('type', 'seguimiento')->delete();
        DB::table('alertas_documentales')->delete();
    }
}
