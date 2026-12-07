<?php

namespace App\Services\Seguimiento;

use App\Models\PasoCertificacion;

class EvidenciasCertificacion
{
    /** @return array{faltantes: list<string>, vencidos: int, sin_fecha: int, completo: bool} */
    public function estado(PasoCertificacion $paso): array
    {
        $exclusiones = $paso->getAttribute('exclusiones') ?? [];
        $esperados = collect($paso->documentos_esperados ?? [])->pluck('codigo')->map(fn ($codigo): string => (string) $codigo)->reject(fn ($codigo) => isset($exclusiones[$codigo]));
        $documentos = $paso->documentos;
        $validos = $documentos->filter(fn ($d) => $d->fecha_vencimiento === null || $d->fecha_vencimiento->toDateString() >= now(config('seguimiento.zona'))->toDateString());
        $faltantes = array_values($esperados->diff($validos->pluck('tipo_documento_codigo'))->all());

        return ['faltantes' => $faltantes, 'vencidos' => $documentos->count() - $validos->count(), 'sin_fecha' => $documentos->whereNull('fecha_vencimiento')->where('sin_vencimiento', false)->count(), 'completo' => $faltantes === [] && $documentos->count() === $validos->count() && $documentos->whereNull('fecha_vencimiento')->where('sin_vencimiento', false)->count() === 0];
    }
}
