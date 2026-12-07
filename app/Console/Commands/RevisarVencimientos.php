<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Seguimiento\IndicadoresAvance;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RevisarVencimientos extends Command
{
    protected $signature = 'seguimiento:vencimientos';

    protected $description = 'Actualiza avisos internos de vencimiento y retira avisos obsoletos';

    public function handle(IndicadoresAvance $indicadores): int
    {
        User::where('estado_cuenta', 'activo')->orderBy('id')->each(function (User $usuario) use ($indicadores): void {
            DB::transaction(function () use ($usuario, $indicadores): void {
                $usuario = User::whereKey($usuario->id)->lockForUpdate()->firstOrFail();
                if (! $usuario->isActive()) {
                    return;
                }
                $claves = [];
                foreach ($indicadores->captura($usuario)['alertas'] as $alerta) {
                    $clave = hash('sha256', $usuario->id.'|'.json_encode($alerta, JSON_THROW_ON_ERROR));
                    $claves[] = $clave;
                    DB::transaction(function () use ($usuario, $alerta, $clave): void {
                        User::whereKey($usuario->id)->lockForUpdate()->firstOrFail();
                        if (DB::table('alertas_documentales')->where('clave', $clave)->exists()) {
                            return;
                        }
                        $id = (string) Str::uuid();
                        DB::table('notifications')->insert(['id' => $id, 'type' => 'seguimiento', 'notifiable_type' => User::class, 'notifiable_id' => $usuario->id, 'data' => json_encode(['referencia' => $alerta['referencia'], 'codigo' => 'VIGENCIA', 'texto' => $alerta['nombre'].' — '.str_replace('_', ' ', $alerta['nivel']), 'url' => '/indicadores', 'clave' => $clave], JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
                        DB::table('alertas_documentales')->insert(['clave' => $clave, 'user_id' => $usuario->id, 'notificacion_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
                    });
                }
                $obsoletas = DB::table('alertas_documentales')->where('user_id', $usuario->id)->whereNotIn('clave', $claves);
                DB::table('notifications')->whereIn('id', (clone $obsoletas)->select('notificacion_id'))->delete();
                $obsoletas->delete();
            }, 3);
        });
        $suspendidas = DB::table('alertas_documentales')->whereIn('user_id', User::where('estado_cuenta', '!=', 'activo')->select('id'));
        DB::table('notifications')->whereIn('id', (clone $suspendidas)->select('notificacion_id'))->delete();
        $suspendidas->delete();
        $this->info('Avisos de vigencia actualizados.');

        return self::SUCCESS;
    }
}
