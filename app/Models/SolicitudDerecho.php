<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['codigo', 'user_id', 'tipo', 'detalle', 'estado', 'respuesta', 'respondido_por', 'respondida_en'])]
class SolicitudDerecho extends Model
{
    protected $table = 'solicitudes_derechos';

    // Artículo 69 DS 016-2024-JUS. El cómputo concreto debe considerar calendario,
    // subsanación y ampliaciones debidamente comunicadas; no son días corridos.
    public const PLAZOS = ['informacion' => 8, 'acceso' => 20, 'rectificacion' => 10, 'cancelacion' => 10, 'oposicion' => 10, 'portabilidad' => 20];

    protected function casts(): array
    {
        return ['detalle' => 'encrypted', 'respuesta' => 'encrypted', 'respondida_en' => 'datetime'];
    }
}
