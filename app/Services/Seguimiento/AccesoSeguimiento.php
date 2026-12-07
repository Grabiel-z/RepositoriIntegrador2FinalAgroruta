<?php

namespace App\Services\Seguimiento;

use App\Enums\RolUsuario;
use App\Models\Certificacion;
use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\Predio;
use App\Models\SolicitudSoporte;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AccesoSeguimiento
{
    /** @return Builder<Predio> */
    public function predios(User $actor): Builder
    {
        $query = Predio::query()->whereHas('user', fn ($q) => $q->where('estado_cuenta', 'activo'));
        if ($actor->hasRole(RolUsuario::Administrador)) {
            return $query;
        }
        if ($actor->hasRole(RolUsuario::Asesor)) {
            return $query->whereIn('id', DB::table('requisitos_roadmap')->whereIn('id', $this->casos($actor)->select('requisito_roadmap_id'))->select('predio_id'));
        }

        return $query->where(fn ($q) => $q->where('user_id', $actor->id)->orWhereIn('id', $this->compartidos($actor)->select('po.predio_id')));
    }

    /** @return Builder<Certificacion> */
    public function certificaciones(User $actor): Builder
    {
        $query = Certificacion::query()->whereHas('organizacionProductora.user', fn ($q) => $q->where('estado_cuenta', 'activo'));
        if ($actor->hasRole(RolUsuario::Administrador)) {
            return $query;
        }
        if ($actor->hasRole(RolUsuario::Asesor)) {
            return $query->whereIn('id', $this->casos($actor)->select('certificacion_id'));
        }

        return $query->where(fn ($q) => $q->whereHas('organizacionProductora', fn ($o) => $o->where('user_id', $actor->id))->orWhereIn('predio_id', $this->compartidos($actor)->select('po.predio_id')));
    }

    /** @return Builder<SolicitudSoporte> */
    private function casos(User $actor): Builder
    {
        return SolicitudSoporte::query()->where('asesor_id', $actor->id)->whereIn('estado', ['abierto', 'en_atencion', 'esperando_agricultor'])->whereHas('solicitante', fn ($q) => $q->where('estado_cuenta', 'activo'));
    }

    public function compartidos(User $actor): \Illuminate\Database\Query\Builder
    {
        return DB::table('predios_organizacion as po')
            ->join('organizaciones_productoras as o', 'o.id', '=', 'po.organizacion_productora_id')
            ->join('users as responsable', 'responsable.id', '=', 'o.user_id')
            ->join('predios as p', 'p.id', '=', 'po.predio_id')
            ->join('miembros_organizacion as m', fn ($j) => $j->on('m.organizacion_productora_id', '=', 'o.id')->on('m.user_id', '=', 'p.user_id'))
            ->where('o.user_id', $actor->id)->where('responsable.estado_cuenta', 'activo')->where('m.estado', 'activo')->whereNull('po.revocado_en');
    }

    public function documento(User $actor, DocumentoRequisito|DocumentoCertificacion $documento): bool
    {
        if (! $actor->isActive()) {
            return false;
        }
        $predioId = $documento instanceof DocumentoRequisito ? $documento->requisitoRoadmap?->predio_id : $documento->pasoCertificacion?->certificacion?->predio_id;
        if ($documento->user_id === $actor->id) {
            return true;
        }
        if ($predioId && $actor->hasRole(RolUsuario::Agricultor) && $this->compartidos($actor)->where('po.predio_id', $predioId)->where('po.documentos', true)->exists()) {
            return true;
        }
        if ($actor->hasRole(RolUsuario::Asesor)) {
            $campo = $documento instanceof DocumentoRequisito ? 'documento_requisito_id' : 'documento_certificacion_id';

            return DB::table('documentos_compartidos_soporte')->where($campo, $documento->id)->whereNull('revocado_en')->whereIn('solicitud_soporte_id', $this->casos($actor)->select('id'))->exists();
        }

        return false;
    }
}
