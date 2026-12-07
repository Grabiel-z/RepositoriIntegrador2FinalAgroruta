<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property User|null $solicitante
 * @property User|null $asesor
 * @property CarbonInterface $ultima_actividad_en
 * @property CarbonInterface|null $resuelto_en
 * @property CarbonInterface|null $cerrado_en
 * @property array<string, mixed>|null $contexto_snapshot
 * @property CarbonInterface|null $primera_respuesta_en
 * @property string $prioridad
 * @property string|null $sla_politica
 * @property int|null $sla_respuesta_minutos
 * @property int|null $sla_resolucion_minutos
 */
#[Fillable(['predio_id', 'codigo', 'solicitante_id', 'asesor_id', 'tema', 'prioridad', 'asunto', 'estado', 'revision', 'requisito_roadmap_id', 'certificacion_id', 'contexto_snapshot', 'ultima_actividad_en', 'resuelto_en', 'cerrado_en', 'motivo_cierre', 'identificador_envio', 'sla_politica', 'sla_respuesta_minutos', 'sla_resolucion_minutos', 'primera_respuesta_en'])]
class SolicitudSoporte extends Model
{
    public const ESTADOS_ABIERTOS = ['abierto', 'en_atencion', 'esperando_agricultor'];

    public const PRIORIDADES = ['baja', 'media', 'alta', 'critica'];

    protected $table = 'solicitudes_soporte';

    protected $attributes = ['estado' => 'abierto', 'prioridad' => 'media', 'revision' => 1];

    protected function casts(): array
    {
        return ['contexto_snapshot' => 'array', 'ultima_actividad_en' => 'datetime', 'resuelto_en' => 'datetime', 'cerrado_en' => 'datetime', 'revision' => 'integer', 'sla_respuesta_minutos' => 'integer', 'sla_resolucion_minutos' => 'integer', 'primera_respuesta_en' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitante_id');
    }

    /** @return BelongsTo<User, $this> */
    public function asesor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asesor_id');
    }

    /** @return HasMany<MensajeSoporte, $this> */
    public function mensajes(): HasMany
    {
        return $this->hasMany(MensajeSoporte::class)->orderBy('id');
    }

    /** @return HasMany<DocumentoCompartidoSoporte, $this> */
    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentoCompartidoSoporte::class);
    }

    /** @return HasMany<EventoSoporte, $this> */
    public function eventos(): HasMany
    {
        return $this->hasMany(EventoSoporte::class)->orderBy('id');
    }

    public function abierta(): bool
    {
        return in_array($this->estado, self::ESTADOS_ABIERTOS, true);
    }
}
