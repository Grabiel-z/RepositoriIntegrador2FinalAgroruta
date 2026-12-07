<?php

namespace Database\Seeders;

use App\Models\Certificacion;
use App\Models\OrganizacionProductora;
use App\Models\Predio;
use App\Models\User;
use App\Services\Certificaciones\CatalogoCertificaciones;
use App\Services\Roadmap\ContextosProductivos;
use App\Services\Roadmap\RoadmapRuleEngine;
use App\Services\Soporte\AtencionSoporte;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UxMultirutasSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== '/tmp/agroruta-ux.sqlite') {
            throw new \RuntimeException('La demostración UX solo admite su base SQLite temporal.');
        }
        if (User::where('email', 'ux@agroruta.test')->exists()) {
            return;
        }
        $this->call(RoadmapCatalogSeeder::class);
        $user = User::factory()->create(['name' => 'Productor de demostración', 'email' => 'ux@agroruta.test']);
        $asesor = User::factory()->create(['name' => 'Asesora de demostración', 'email' => 'asesor.ux@agroruta.test', 'rol' => 'asesor']);
        $admin = User::factory()->create(['name' => 'Administradora de demostración', 'email' => 'admin.ux@agroruta.test', 'rol' => 'administrador']);
        $unidad = null;
        $mango = null;
        foreach ([['Mango', 'Edward'], ['Palto', 'Hass']] as [$cultivo, $variedad]) {
            $p = Predio::create([
                'user_id' => $user->id, 'nombre_unidad' => 'Parcela de demostración', 'cultivo' => $cultivo, 'variedad' => $variedad,
                'presentacion' => 'fresco', 'uso_producto' => 'consumo', 'hectareas' => 2,
                'departamento' => 'Piura', 'provincia' => 'Morropón', 'distrito' => 'Chulucanas',
                'mercado_destino' => 'USA - Estados Unidos (USDA / APHIS)', 'pais_origen_codigo' => 'PE', 'pais_destino_codigo' => 'US',
                'perfil_comprador' => 'Importador comercial estadounidense', 'perfil_comprador_codigo' => 'US_IMPORTER', 'campana' => '2026/2027',
            ]);
            app(ContextosProductivos::class)->vincular($p, $unidad);
            $unidad = $p->cultivoCampana->unidad_productiva_id;
            foreach (app(RoadmapRuleEngine::class)->generate($p) as $paso) {
                if ($paso['estado'] === 'completado') {
                    $paso['estado'] = 'en_proceso';
                }
                $p->requisitos()->create($paso);
            }
            $mango ??= $p;
        }
        $org = OrganizacionProductora::create(['user_id' => $user->id, 'nombre' => 'Mi producción', 'tipo' => 'individual']);
        foreach (['BPA-SENASA', 'ORGANICA-SENASA'] as $codigo) {
            $plantilla = app(CatalogoCertificaciones::class)->obtener($codigo);
            $cert = Certificacion::create(['organizacion_productora_id' => $org->id, 'predio_id' => $mango->id, 'codigo' => $codigo, 'nombre' => $plantilla['nombre'], 'estado' => 'en_preparacion', 'alcance' => ['cultivo' => $mango->cultivo, 'variedad' => $mango->variedad, 'predio' => $mango->nombre_unidad, 'campana' => '2026/2027', 'fuentes' => $plantilla['fuentes']]]);
            app(CatalogoCertificaciones::class)->crearPasos($cert);
        }
        $caso = app(AtencionSoporte::class)->crear($user, ['tema' => 'documentos', 'asunto' => 'Ayuda para organizar mis evidencias', 'cuerpo' => 'Quiero saber qué documentos debo subir primero para continuar.', 'identificador_envio' => (string) Str::uuid()]);
        app(AtencionSoporte::class)->asignar($admin, $caso, $asesor->id, $caso->revision, 'Demostración de atención');
        $caso->refresh();
        app(AtencionSoporte::class)->responder($asesor, $caso, ['cuerpo' => 'Abre el paso pendiente de tu ruta y adjunta allí los documentos indicados. También puedes compartirlos en esta conversación.', 'revision' => $caso->revision, 'identificador_envio' => (string) Str::uuid()]);
    }
}
