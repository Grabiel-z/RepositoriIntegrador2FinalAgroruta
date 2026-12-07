<?php

namespace App\Services\Expediente;

use App\Models\AdjuntoSoporte;
use App\Models\DocumentoCertificacion;
use App\Models\User;
use Illuminate\Support\Collection;

class BibliotecaArchivos
{
    /** @return Collection<int, array<string, mixed>> */
    public function adicionales(User $user): Collection
    {
        $certificados = DocumentoCertificacion::where('user_id', $user->id)
            ->with('pasoCertificacion.certificacion.predio')->latest()->get()->map(function (DocumentoCertificacion $d): array {
                $paso = $d->pasoCertificacion;
                $c = $paso->certificacion;
                $vencimiento = $d->fecha_vencimiento;
                $estado = ! $vencimiento ? 'sin_fecha' : ($vencimiento->isBefore(today()) ? 'vencido' : ($vencimiento->lte(today()->addDays(30)->endOfDay()) ? 'proximo' : 'vigente'));

                return [
                    'id' => $d->id, 'referencia' => 'certificacion:'.$d->id, 'origen' => 'certificacion',
                    'titulo' => $d->titulo, 'nombre_original' => $d->nombre_original, 'tipo_documento_codigo' => $d->tipo_documento_codigo,
                    'tamano_bytes' => $d->tamano_bytes, 'mime_type' => $d->mime_type,
                    'fecha_documento' => $d->fecha_documento?->toDateString(), 'fecha_vencimiento' => $vencimiento?->toDateString(),
                    'estado_vencimiento' => $estado, 'created_at' => $d->created_at?->toDateString(),
                    'predio_id' => $c->predio_id, 'ruta_id' => 'certificacion:'.$c->id,
                    'predio_nombre' => data_get($c->alcance, 'predio') ?? $c->predio?->nombre_unidad,
                    'cultivo' => data_get($c->alcance, 'cultivo') ?? $c->predio?->cultivo,
                    'ruta_nombre' => $c->nombre,
                    'url_descarga' => route('certificaciones.documentos.download', $d, false),
                    'url_paso' => route('certificaciones.show', $c, false).'#paso-'.$paso->id,
                    'requisito' => ['id' => null, 'nombre' => $paso->nombre, 'etapa' => ['orden' => 99, 'nombre' => 'Certificaciones'], 'organizacion_documental' => null],
                ];
            });
        $adjuntos = AdjuntoSoporte::where('user_id', $user->id)->latest()->get()->map(fn (AdjuntoSoporte $d): array => [
            'id' => $d->id, 'referencia' => 'adjunto:'.$d->id, 'origen' => 'soporte',
            'titulo' => null, 'nombre_original' => $d->nombre_original, 'tipo_documento_codigo' => null,
            'tamano_bytes' => $d->tamano_bytes, 'mime_type' => $d->getAttribute('mime_type'),
            'fecha_documento' => null, 'fecha_vencimiento' => null, 'estado_vencimiento' => 'sin_fecha', 'created_at' => $d->created_at?->toDateString(),
            'predio_id' => null, 'ruta_id' => 'soporte:'.$d->getAttribute('solicitud_soporte_id'), 'predio_nombre' => null, 'cultivo' => null,
            'ruta_nombre' => 'Consulta de soporte', 'url_descarga' => route('ayuda.adjuntos.download', $d, false),
            'url_paso' => route('ayuda.solicitudes.show', $d->getAttribute('solicitud_soporte_id'), false),
            'requisito' => ['id' => null, 'nombre' => 'Adjunto de consulta', 'etapa' => ['orden' => 99, 'nombre' => 'Soporte'], 'organizacion_documental' => null],
        ]);

        /** @var Collection<int, array<string, mixed>> $resultado */
        $resultado = $certificados->concat($adjuntos)->values();

        return $resultado;
    }
}
