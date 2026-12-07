<?php

namespace App\Observers;

use App\Models\OrganizacionProductora;
use Illuminate\Support\Facades\DB;

class OrganizacionObserver
{
    public function created(OrganizacionProductora $organizacion): void
    {
        DB::table('miembros_organizacion')->insertOrIgnore(['organizacion_productora_id' => $organizacion->id, 'user_id' => $organizacion->user_id, 'funcion' => 'responsable', 'estado' => 'activo', 'aceptado_en' => now(), 'created_at' => now(), 'updated_at' => now()]);
    }
}
