<?php

namespace App\Services\Seguimiento;

use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\PasoCertificacion;
use App\Models\RequisitoRoadmap;
use App\Models\SolicitudSoporte;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IndicadoresAvance
{
    public function __construct(
        private AccesoSeguimiento $acceso,
        private EvidenciasCertificacion $evidencias,
        private TransicionesAvance $transiciones,
    ) {}

    /** @param array<string, mixed> $filtros
     * @return array<string, mixed> */
    public function captura(User $actor, array $filtros = []): array
    {
        $prediosQuery = $this->acceso->predios($actor);
        $certQuery = $this->acceso->certificaciones($actor);
        if (! empty($filtros['predio_id'])) {
            abort_unless((clone $prediosQuery)->whereKey($filtros['predio_id'])->exists(), 403);
            $prediosQuery->whereKey($filtros['predio_id']);
            $certQuery->where('predio_id', $filtros['predio_id']);
        }
        if (! empty($filtros['organizacion_id'])) {
            $org = DB::table('organizaciones_productoras')->where('id', (int) $filtros['organizacion_id'])->first();
            abort_unless($org && ($org->user_id === $actor->id || $actor->rol->value === 'administrador'), 403);
            $ids = DB::table('predios_organizacion as po')->join('predios as p', 'p.id', '=', 'po.predio_id')->join('miembros_organizacion as m', fn ($j) => $j->on('m.organizacion_productora_id', '=', 'po.organizacion_productora_id')->on('m.user_id', '=', 'p.user_id'))->where('po.organizacion_productora_id', $org->id)->where('m.estado', 'activo')->whereNull('po.revocado_en')->pluck('po.predio_id')->merge(Certificacion::where('organizacion_productora_id', $org->id)->whereNotNull('predio_id')->pluck('predio_id'))->unique();
            $prediosQuery->whereIn('id', $ids);
            $certQuery->where(fn ($q) => $q->where('organizacion_productora_id', $org->id)->orWhereIn('predio_id', $ids));
        }
        if (! empty($filtros['certificacion'])) {
            $certQuery->where('codigo', $filtros['certificacion']);
            $prediosQuery->whereIn('id', (clone $certQuery)->select('predio_id'));
        }
        if (! empty($filtros['destino'])) {
            $prediosQuery->where('pais_destino_codigo', $filtros['destino']);
            $certQuery->whereIn('predio_id', (clone $prediosQuery)->select('id'));
        }
        $predios = $prediosQuery->with(['user', 'requisitos' => fn ($q) => $q->where('visible_en_roadmap', true)->when($actor->rol->value === 'asesor', fn ($r) => $r->whereIn('id', SolicitudSoporte::where('asesor_id', $actor->id)->whereIn('estado', ['abierto', 'en_atencion', 'esperando_agricultor'])->select('requisito_roadmap_id')))->with(['documentos', 'versionRequisito.fuenteRegulatoria'])])->get();
        $certificaciones = $certQuery->with(['organizacionProductora', 'pasos.documentos'])->get();
        $filas = [];
        $archivos = [];
        $alertas = [];
        $resumenPredios = [];
        $resumenCertificaciones = [];
        $historias = DB::table('eventos_avance')->whereIn('requisito_roadmap_id', $predios->flatMap(fn ($p) => $p->requisitos->pluck('id')))->orWhereIn('paso_certificacion_id', $certificaciones->flatMap(fn ($c) => $c->pasos->pluck('id')))->orderBy('ocurrido_en')->orderBy('id')->get();
        $prediosConDependencias = $predios
            ->filter(fn ($p) => $p->requisitos->contains(fn (RequisitoRoadmap $req): bool => $this->transiciones->dependencias($req) !== []))
            ->pluck('id')
            ->all();
        /** @var array<int, list<string>> $completadosPorPredio */
        $completadosPorPredio = $prediosConDependencias === []
            ? []
            : RequisitoRoadmap::query()
                ->whereIn('predio_id', $prediosConDependencias)
                ->where('estado', 'completado')
                ->get(['predio_id', 'codigo_tramite'])
                ->groupBy('predio_id')
                ->map(fn (Collection $items): array => array_values($items->pluck('codigo_tramite')->all()))
                ->all();

        $certificacionesConDependencias = $certificaciones
            ->filter(fn ($c) => $c->pasos->contains(fn (PasoCertificacion $paso): bool => $this->transiciones->dependencias($paso) !== []))
            ->pluck('id')
            ->all();
        /** @var array<int, list<string>> $completadosPorCertificacion */
        $completadosPorCertificacion = $certificacionesConDependencias === []
            ? []
            : PasoCertificacion::query()
                ->whereIn('certificacion_id', $certificacionesConDependencias)
                ->where('estado', 'organizado')
                ->get(['certificacion_id', 'codigo'])
                ->groupBy('certificacion_id')
                ->map(fn (Collection $items): array => array_values($items->pluck('codigo')->all()))
                ->all();

        foreach ($predios as $predio) {
            $total = $predio->requisitos->count();
            $completos = $predio->requisitos->where('estado', 'completado')->count();
            $cobertura = collect(config()->array('gestion.rutas_priorizadas', []))->contains(fn (array $perfil): bool => collect($perfil)->every(fn ($valor, $clave) => $predio->getAttribute($clave) === $valor));
            $resumenPredios[] = ['id' => $predio->id, 'nombre' => $predio->nombre_unidad, 'productor_id' => $predio->user_id, 'productor' => $predio->user->name, 'cultivo' => $predio->cultivo, 'destino' => $predio->pais_destino_codigo, 'requisitos' => $total, 'completados' => $completos, 'avance' => $total ? round($completos / $total * 100, 1) : null, 'cobertura' => $cobertura];
            $completadosPredio = $completadosPorPredio[$predio->id] ?? [];
            foreach ($predio->requisitos as $req) {
                $eventos = $historias->where('requisito_roadmap_id', $req->id)->values();
                $filas[] = ['id' => 'ruta-'.$req->id, 'predio_id' => $predio->id, 'certificacion' => null, 'nombre' => $req->nombre, 'estado' => $req->estado, 'etapa' => data_get($req->origen_regla, 'ruta.etapa_nombre', 'Ruta de exportación'), 'grupo' => 'ruta-'.$predio->id.'-'.data_get($req->origen_regla, 'ruta.etapa_codigo', 'general'), 'comparacion' => 'ruta-'.$req->codigo_tramite.'-'.$req->version_requisito_id, 'pendientes' => $this->transiciones->pendientes($req, $completadosPredio), ...$this->tiempos($eventos, $req->estado)];
                foreach ($req->documentos as $documento) {
                    $this->agregarDocumento($actor, $documento, $req->nombre, $predio->id, null, $filtros, $archivos, $alertas);
                }
                if ($req->versionRequisito && ($req->versionRequisito->estado_catalogo !== 'activo' || $req->versionRequisito->fuenteRegulatoria->estado_revision !== 'vigente' || $req->versionRequisito->fuenteRegulatoria->vigente_hasta?->toDateString() < now(config('seguimiento.zona'))->toDateString() && $req->versionRequisito->fuenteRegulatoria->vigente_hasta !== null)) {
                    $alertas[] = ['referencia' => 'fuente-'.$req->id, 'tipo' => 'fuente', 'predio_id' => $predio->id, 'nombre' => $req->nombre, 'nivel' => 'requiere_revision', 'fecha' => null];
                }
            }
        }
        foreach ($certificaciones as $certificacion) {
            $organizados = 0;
            $sinFecha = 0;
            $completadosCertificacion = $completadosPorCertificacion[$certificacion->id] ?? [];
            foreach ($certificacion->pasos as $paso) {
                $evaluacion = $this->evidencias->estado($paso);
                $sinFecha += $evaluacion['sin_fecha'];
                $organizados += (int) ($paso->estado === 'organizado' && $evaluacion['completo']);
                $filas[] = ['id' => 'paso-'.$paso->id, 'predio_id' => $certificacion->predio_id, 'certificacion' => $certificacion->codigo, 'nombre' => $paso->nombre, 'estado' => $paso->estado, 'etapa' => $certificacion->nombre, 'grupo' => 'certificacion-'.$certificacion->id, 'comparacion' => 'paso-'.$certificacion->codigo.'-'.$paso->codigo, 'pendientes' => $this->transiciones->pendientes($paso, $completadosCertificacion), ...$this->tiempos($historias->where('paso_certificacion_id', $paso->id)->values(), $paso->estado)];
                foreach ($paso->documentos as $documento) {
                    $this->agregarDocumento($actor, $documento, $paso->nombre, $certificacion->predio_id, $certificacion->codigo, $filtros, $archivos, $alertas);
                }
            }
            $total = $certificacion->pasos->count();
            $vencida = $certificacion->fecha_vencimiento && $certificacion->fecha_vencimiento->toDateString() < now(config('seguimiento.zona'))->toDateString();
            $resumenCertificaciones[] = ['id' => $certificacion->id, 'organizacion_id' => $certificacion->organizacion_productora_id, 'predio_id' => $certificacion->predio_id, 'codigo' => $certificacion->codigo, 'nombre' => $certificacion->nombre, 'estado' => $certificacion->estado, 'pasos' => $total, 'organizados' => $organizados, 'preparacion' => $total ? round($organizados / $total * 100, 1) : null, 'vigencias_sin_confirmar' => $sinFecha, 'listo' => $total > 0 && $organizados === $total && ! $vencida && $sinFecha === 0];
            $nivel = $this->nivel($certificacion->fecha_vencimiento?->toDateString());
            if ($nivel) {
                $alertas[] = ['referencia' => 'certificacion-'.$certificacion->id, 'tipo' => 'certificacion', 'predio_id' => $certificacion->predio_id, 'nombre' => $certificacion->nombre, 'nivel' => $nivel, 'fecha' => $certificacion->fecha_vencimiento?->toDateString()];
            }
        }
        $etapas = collect($filas)->groupBy('grupo')->map(function ($grupo): ?array {
            if ($grupo->contains(fn ($r) => $r['inicio'] === null) || $grupo->contains(fn ($r) => ! in_array($r['estado'], ['completado', 'organizado'], true))) {
                return null;
            }
            /** @var list<array{int, int}> $intervalosSinOrden */
            $intervalosSinOrden = [];
            foreach ($grupo as $fila) {
                foreach ($fila['intervalos'] as $intervalo) {
                    $intervalosSinOrden[] = $intervalo;
                }
            }
            $intervalos = collect($intervalosSinOrden)->sortBy(fn ($r) => $r[0])->values();
            $segundos = 0;
            $inicio = null;
            $fin = null;
            foreach ($intervalos as $intervalo) {
                if ($inicio === null) {
                    $inicio = $intervalo[0];
                    $fin = $intervalo[1];

                    continue;
                }
                if ($intervalo[0] <= $fin) {
                    $fin = max($fin, $intervalo[1]);

                    continue;
                }
                $segundos += $fin - $inicio;
                $inicio = $intervalo[0];
                $fin = $intervalo[1];
            }
            if ($inicio !== null) {
                $segundos += $fin - $inicio;
            }

            return ['nombre' => $grupo->first()['etapa'], 'dias' => round($segundos / 86400, 2)];
        })->filter()->values();
        // Las estimaciones usan únicamente datos dentro del alcance autorizado del actor.
        foreach ($filas as &$fila) {
            $muestras = collect($filas)->where('comparacion', $fila['comparacion'])->whereNotNull('fin')->whereNotNull('inicio')->pluck('duracion_dias')->sort()->values();
            $fila['muestra'] = $muestras->count();
            $fila['estimacion'] = null;
            $fila['riesgo_retraso'] = false;
            if ($muestras->count() >= (int) config('seguimiento.muestra_minima') && $fila['inicio'] && $fila['fin'] === null) {
                $mediana = (float) $muestras->median();
                $p75 = (float) $muestras[(int) floor(($muestras->count() - 1) * .75)];
                $fila['estimacion'] = CarbonImmutable::parse($fila['inicio'])->addSeconds((int) ($mediana * 86400))->toDateString();
                $fila['riesgo_retraso'] = $fila['dias_en_estado'] !== null && $fila['dias_en_estado'] > $p75;
            }
        }
        unset($fila);
        $miembros = collect($resumenPredios)->pluck('productor_id')->unique();
        if (! empty($filtros['organizacion_id'])) {
            $miembros = DB::table('miembros_organizacion')->where('organizacion_productora_id', $filtros['organizacion_id'])->where('estado', 'activo')->join('users', 'users.id', '=', 'miembros_organizacion.user_id')->where('users.estado_cuenta', 'activo')->pluck('user_id')->unique();
        }
        $listos = collect($resumenPredios)->filter(function ($p) use ($resumenCertificaciones) {
            $certs = collect($resumenCertificaciones)->where('predio_id', $p['id']);

            return $p['cobertura'] && $p['avance'] === 100.0 && $certs->isNotEmpty() && $certs->every(fn ($c) => $c['listo']);
        })->pluck('productor_id')->unique()->intersect($miembros)->count();

        return ['generado_en' => now()->toIso8601String(), 'zona' => config('seguimiento.zona'), 'filtros' => $filtros, 'nota' => 'Estado al generar. El período filtra actividad y evidencias; la preparación documental no acredita aprobación institucional ni capacidad comercial.', 'predios' => $resumenPredios, 'certificaciones' => $resumenCertificaciones, 'requisitos' => $filas, 'evidencias' => $archivos, 'alertas' => $alertas, 'etapas' => $etapas->all(), 'promedio_dias_etapa' => $etapas->isEmpty() ? null : round((float) $etapas->avg('dias'), 2), 'muestra_etapas' => $etapas->count(), 'cuellos' => collect($filas)->whereIn('estado', ['en_proceso', 'en_revision'])->sortByDesc('dias_en_estado')->take(10)->values()->all(), 'asociados' => ['total' => $miembros->count(), 'preparados' => $listos, 'porcentaje' => $miembros->count() ? round($listos / $miembros->count() * 100, 1) : null], 'actividad' => $historias->filter(fn ($e) => $this->enPeriodo((string) $e->ocurrido_en, $filtros))->map(fn ($e) => ['requisito_id' => $e->requisito_roadmap_id, 'paso_id' => $e->paso_certificacion_id, 'anterior' => $e->anterior, 'estado' => $e->estado, 'fecha' => $e->ocurrido_en, 'historico_desconocido' => (bool) $e->historico_desconocido])->values()->all()];
    }

    /** @param Collection<int, \stdClass> $eventos
     * @return array<string, mixed> */
    private function tiempos(Collection $eventos, string $estado): array
    {
        $inicio = null;
        $abierto = null;
        $intervalos = [];
        $ultimo = $eventos->last();
        foreach ($eventos as $evento) {
            $instante = CarbonImmutable::parse($evento->ocurrido_en)->getTimestamp();
            if ($evento->historico_desconocido) {
                $abierto = null;

                continue;
            }
            if (in_array($evento->estado, ['en_proceso', 'en_revision'], true) && $abierto === null) {
                $abierto = $instante;
                $inicio ??= (string) $evento->ocurrido_en;
            }
            if (in_array($evento->estado, ['completado', 'organizado', 'bloqueado', 'por_organizar'], true) && $abierto !== null) {
                $intervalos[] = [$abierto, $instante];
                $abierto = null;
            }
        }
        $fin = $inicio && $ultimo && in_array($estado, ['completado', 'organizado'], true) ? (string) $ultimo->ocurrido_en : null;
        $dias = $ultimo && ! $ultimo->historico_desconocido ? round(CarbonImmutable::parse($ultimo->ocurrido_en)->diffInSeconds(now()) / 86400, 2) : null;
        $segundos = array_sum(array_map(fn ($r) => $r[1] - $r[0], $intervalos));

        return ['inicio' => $inicio, 'fin' => $fin, 'dias_en_estado' => $dias, 'duracion_dias' => $inicio && $fin ? round($segundos / 86400, 2) : null, 'intervalos' => $intervalos];
    }

    public function nivel(?string $fecha): ?string
    {
        if ($fecha === null) {
            return null;
        }
        $dias = (int) now(config('seguimiento.zona'))->startOfDay()->diffInDays(CarbonImmutable::parse($fecha, config('seguimiento.zona'))->startOfDay(), false);

        if ($dias < 0) {
            return 'vencido';
        }
        $umbrales = config()->array('seguimiento.alertas_dias', [7, 30]);
        sort($umbrales);
        foreach ($umbrales as $umbral) {
            if ($dias <= (int) $umbral) {
                return 'vence_'.(int) $umbral.'_dias';
            }
        }

        return null;
    }

    /** @param array<string, mixed> $filtros */
    private function enPeriodo(string $fecha, array $filtros): bool
    {
        $dia = CarbonImmutable::parse($fecha, 'UTC')->setTimezone(config('seguimiento.zona'))->toDateString();

        return (empty($filtros['desde']) || $dia >= $filtros['desde']) && (empty($filtros['hasta']) || $dia <= $filtros['hasta']);
    }

    /** @param array<string, mixed> $filtros
     * @param list<array<string, mixed>> $archivos
     * @param list<array<string, mixed>> $alertas */
    private function agregarDocumento(User $actor, DocumentoRequisito|DocumentoCertificacion $documento, string $paso, ?int $predioId, ?string $certificacion, array $filtros, array &$archivos, array &$alertas): void
    {
        $permitido = $this->acceso->documento($actor, $documento);
        $nivel = $this->nivel($documento->fecha_vencimiento?->toDateString());
        if ($nivel) {
            $alertas[] = ['referencia' => 'documento-'.($documento instanceof DocumentoRequisito ? 'requisito-' : 'certificacion-').$documento->id, 'tipo' => 'documento', 'predio_id' => $predioId, 'nombre' => $permitido ? $documento->nombre_original : $paso.' — evidencia privada', 'nivel' => $nivel, 'fecha' => $documento->fecha_vencimiento?->toDateString()];
        }
        if ($permitido && $this->enPeriodo((string) $documento->created_at, $filtros)) {
            $archivos[] = ['id' => $documento->id, 'tipo' => $documento instanceof DocumentoRequisito ? 'requisito' : 'certificacion', 'predio_id' => $predioId, 'certificacion' => $certificacion, 'paso' => $paso, 'nombre' => $documento->nombre_original, 'codigo' => $documento->tipo_documento_codigo, 'fecha' => $documento->fecha_documento?->toDateString(), 'vence' => $documento->fecha_vencimiento?->toDateString(), 'vigencia' => $documento->fecha_vencimiento === null ? ($documento->getAttribute('sin_vencimiento') ? 'sin_caducidad_declarada' : 'sin_confirmar') : ($nivel === 'vencido' ? 'vencido' : 'vigente'), 'bytes' => $documento->tamano_bytes];
        }
    }
}
