<?php

namespace Database\Seeders;

use App\Models\Certificacion;
use App\Models\OrganizacionProductora;
use App\Models\PasoCertificacion;
use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use Illuminate\Database\Seeder;

class SeguimientoDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new \LogicException('Los datos QA solo se crean en entorno local.');
        }
        for ($i = 1; $i <= 10; $i++) {
            $usuario = User::firstOrCreate(['email' => "productor.{$i}@qa.agroruta.test"], ['name' => "Productor QA {$i}", 'password' => 'PruebaAgro2026!']);
            $predio = Predio::firstOrCreate(['user_id' => $usuario->id, 'nombre_unidad' => "Predio QA {$i}"], ['cultivo' => 'Mango', 'variedad' => 'Edward', 'presentacion' => 'fresco', 'hectareas' => 2, 'departamento' => 'Piura', 'provincia' => 'Piura', 'distrito' => 'Piura', 'mercado_destino' => 'USA', 'pais_destino_codigo' => 'US', 'perfil_comprador' => 'Importador comercial estadounidense', 'perfil_comprador_codigo' => 'US_IMPORTER']);
            $org = OrganizacionProductora::firstOrCreate(['user_id' => $usuario->id, 'tipo' => 'cooperativa'], ['nombre' => "Organización QA {$i}"]);
            $cert = Certificacion::firstOrCreate(['organizacion_productora_id' => $org->id, 'predio_id' => $predio->id, 'codigo' => 'BPA-SENASA'], ['nombre' => 'Simulación QA de 15 pasos', 'alcance' => ['qa' => true, 'nota' => 'Escenario sintético para comprobar el asistente; no es una plantilla normativa.']]);
            for ($paso = 1; $paso <= 15; $paso++) {
                $codigo = sprintf('qa_documento_%02d', $paso);
                PasoCertificacion::firstOrCreate(['certificacion_id' => $cert->id, 'codigo' => sprintf('QA-PASO-%02d', $paso)], ['nombre' => "Paso QA {$paso}", 'descripcion' => 'Paso sintético para medición de interacción.', 'orden' => $paso, 'documentos_esperados' => [['codigo' => $codigo, 'nombre' => "Documento QA {$paso}"]]]);
            }
            RequisitoRoadmap::firstOrCreate(['predio_id' => $predio->id, 'codigo_tramite' => 'QA-PERFIL'], ['nombre' => 'Perfil QA', 'categoria' => 'legal', 'estado' => 'en_proceso', 'visible_en_roadmap' => true]);
        }
    }
}
