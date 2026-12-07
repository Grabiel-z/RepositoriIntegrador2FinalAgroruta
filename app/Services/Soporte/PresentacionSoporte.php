<?php

namespace App\Services\Soporte;

use App\Enums\RolUsuario;
use App\Models\AdjuntoSoporte;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\SolicitudSoporte;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class PresentacionSoporte
{
    /**
     * @return Builder<SolicitudSoporte> */
    public function consulta(User $actor): Builder
    {
        $query = SolicitudSoporte::query();
        if ($actor->hasRole(RolUsuario::Agricultor)) {
            $query->where('solicitante_id', $actor->id);
        }
        if ($actor->hasRole(RolUsuario::Asesor)) {
            $query->where('asesor_id', $actor->id)->whereHas('solicitante', fn (Builder $q) => $q->where('estado_cuenta', 'activo'));
        }

        return $query;
    }

    /** @param Builder<SolicitudSoporte> $query
     * @return Builder<SolicitudSoporte> */
    public function conLectura(Builder $query, User $actor): Builder
    {
        return $query->withExists(['mensajes as sin_leer' => $this->mensajesSinLeer($actor)]);
    }

    /** @param Builder<SolicitudSoporte> $query
     * @return Builder<SolicitudSoporte> */
    public function sinLeer(Builder $query, User $actor): Builder
    {
        return $query->whereHas('mensajes', $this->mensajesSinLeer($actor));
    }

    private function mensajesSinLeer(User $actor): Closure
    {
        return fn ($query) => $query->where('autor_id', '!=', $actor->id)->whereNotExists(fn ($lectura) => $lectura->selectRaw('1')->from('lecturas_soporte')->whereColumn('lecturas_soporte.solicitud_soporte_id', 'mensajes_soporte.solicitud_soporte_id')->where('lecturas_soporte.user_id', $actor->id)->whereColumn('lecturas_soporte.ultimo_mensaje_id', '>=', 'mensajes_soporte.id'));
    }

    /**
     * @return array<int,array<string,mixed>> */
    public function archivos(User $actor): array
    {
        if (! $actor->hasRole(RolUsuario::Agricultor)) {
            return [];
        }

        return DocumentoRequisito::where('user_id', $actor->id)->with('requisitoRoadmap.predio')->orderByDesc('id')->get()->map(fn (DocumentoRequisito $doc): array => [
            'referencia' => 'requisito:'.$doc->id, 'nombre' => $doc->nombre_original,
            'predio_id' => $doc->requisitoRoadmap?->predio_id,
            'origen' => implode(' · ', array_filter([$doc->requisitoRoadmap?->predio?->cultivo, $doc->requisitoRoadmap?->predio?->variedad, $doc->requisitoRoadmap?->nombre])),
        ])->concat(DocumentoCertificacion::where('user_id', $actor->id)->with('pasoCertificacion.certificacion.predio')->orderByDesc('id')->get()->map(fn (DocumentoCertificacion $doc): array => [
            'referencia' => 'certificacion:'.$doc->id, 'nombre' => $doc->nombre_original,
            'predio_id' => $doc->pasoCertificacion->certificacion->predio_id,
            'origen' => implode(' · ', array_filter([data_get($doc->pasoCertificacion->certificacion->alcance, 'cultivo'), $doc->pasoCertificacion->certificacion->nombre, $doc->pasoCertificacion->nombre])),
        ]))->concat(AdjuntoSoporte::where('user_id', $actor->id)->orderByDesc('id')->get()->map(fn (AdjuntoSoporte $doc): array => [
            'referencia' => 'adjunto:'.$doc->id, 'nombre' => $doc->nombre_original, 'predio_id' => null, 'origen' => 'Adjunto de soporte',
        ]))->values()->all();
    }

    /**
     * @return array<string,mixed> */
    public function detalle(User $actor, SolicitudSoporte $caso): array
    {
        abort_unless(Gate::forUser($actor)->allows('view', $caso), 404);
        $caso->load(['solicitante', 'asesor', 'mensajes.autor', 'eventos.actor', 'documentos.documentoRequisito', 'documentos.documentoCertificacion', 'documentos.adjuntoSoporte']);

        return [
            'sla' => app(SlaSoporte::class)->evaluar($caso),
            'id' => $caso->id, 'codigo' => $caso->codigo, 'asunto' => $caso->asunto, 'tema' => $caso->tema, 'prioridad' => $caso->prioridad, 'estado' => $caso->estado, 'revision' => $caso->revision,
            'agricultor' => $caso->solicitante->name ?? 'Cuenta eliminada', 'solicitante_activo' => $caso->solicitante?->isActive() ?? false,
            'asesor' => $caso->asesor?->name, 'asesor_id' => $caso->asesor_id, 'contexto' => $caso->contexto_snapshot,
            'mensajes' => $caso->mensajes->map(fn ($msg): array => ['id' => $msg->id, 'autor' => $msg->autor->name ?? 'Cuenta eliminada', 'cuerpo' => $msg->cuerpo, 'fecha' => $msg->created_at?->toIso8601String()]),
            'eventos' => $caso->eventos->map(fn ($evt): array => ['id' => $evt->id, 'autor' => $evt->actor->name ?? 'Cuenta eliminada', 'tipo' => $evt->tipo, 'datos' => $evt->datos, 'fecha' => $evt->created_at?->toIso8601String()]),
            'documentos' => $caso->documentos->map(fn ($doc): array => ['id' => $doc->id, 'nombre' => $doc->nombre_snapshot, 'revocado' => $doc->revocado_en !== null, 'disponible' => $doc->archivo() !== null,
                'url_propietario' => $actor->id === $caso->solicitante_id ? match ($doc->tipo_documento) {
                    'requisito' => route('documentos.download', $doc->documento_id_original, false), 'certificacion' => route('certificaciones.documentos.download', $doc->documento_id_original, false), 'adjunto' => route('ayuda.adjuntos.download', $doc->documento_id_original, false), default => null
                } : null,
                'puede_descargar' => Gate::forUser($actor)->allows('download', $caso) && $doc->revocado_en === null && $doc->archivo() !== null]),
            'puede_responder' => Gate::forUser($actor)->allows('respond', $caso),
            'puede_compartir' => Gate::forUser($actor)->allows('share', $caso),
        ];
    }
}
