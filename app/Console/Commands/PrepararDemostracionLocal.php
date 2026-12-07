<?php

namespace App\Console\Commands;

use App\Models\Certificacion;
use App\Models\DocumentoRequisito;
use App\Models\OrganizacionProductora;
use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\SolicitudDerecho;
use App\Models\User;
use App\Services\Certificaciones\CatalogoCertificaciones;
use App\Services\Privacidad\AvisoPrivacidad;
use App\Services\Roadmap\RoadmapRuleEngine;
use App\Services\Soporte\AtencionSoporte;
use Dompdf\Dompdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrepararDemostracionLocal extends Command
{
    protected $signature = 'demo:preparar';

    protected $description = 'Crea exclusivamente datos ficticios en el esquema QA aislado';

    public function handle(AvisoPrivacidad $aviso, AtencionSoporte $soporte): int
    {
        $archivo = '/run/secrets/demo-password';
        if (! app()->environment('staging') || config('database.connections.mysql.database') !== 'agroruta_qa'
            || config('privacidad.modo') !== 'demostracion' || ! is_file($archivo)
            || ! in_array(parse_url((string) config('app.url'), PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
            $this->error('Demostración bloqueada fuera de QA local con secreto temporal.');

            return self::FAILURE;
        }
        $password = trim((string) file_get_contents($archivo));
        if (strlen($password) < 20 || User::exists()) {
            $this->error('Usa una base QA vacía y una contraseña temporal robusta.');

            return self::FAILURE;
        }
        $usuarios = [];
        foreach (['agricultor', 'asesor', 'administrador'] as $rol) {
            $u = new User(['name' => ucfirst($rol).' ficticio QA', 'email' => $rol.'@demo.invalid', 'password' => $password]);
            $u->forceFill(['rol' => $rol, 'estado_cuenta' => 'activo', 'email_verified_at' => now()])->save();
            $aviso->registrar($u, true);
            $usuarios[$rol] = $u;
        }
        $agricultor = $usuarios['agricultor'];
        $predio = Predio::create(['user_id' => $agricultor->id, 'nombre_unidad' => 'Parcela ficticia de exposición', 'cultivo' => 'Mango', 'variedad' => 'Edward', 'hectareas' => 2, 'departamento' => 'Piura', 'provincia' => 'Piura', 'distrito' => 'Piura', 'mercado_destino' => 'USA', 'pais_origen_codigo' => 'PE', 'pais_destino_codigo' => 'US', 'presentacion' => 'fresco', 'uso_producto' => 'consumo', 'perfil_comprador' => 'Importador comercial estadounidense', 'perfil_comprador_codigo' => 'US_IMPORTER']);
        foreach (app(RoadmapRuleEngine::class)->generate($predio) as $etapa) {
            RequisitoRoadmap::create(['predio_id' => $predio->id, 'visible_en_roadmap' => true, ...$etapa]);
        }
        $org = OrganizacionProductora::create(['user_id' => $agricultor->id, 'nombre' => 'Asociación ficticia QA', 'tipo' => 'asociacion']);
        $cert = Certificacion::create(['organizacion_productora_id' => $org->id, 'predio_id' => $predio->id, 'codigo' => 'BPA-SENASA', 'nombre' => 'Preparación BPA con datos ficticios QA', 'alcance' => ['nota' => 'Escenario sintético, no una certificación oficial.']]);
        app(CatalogoCertificaciones::class)->crearPasos($cert);
        $requisito = $predio->requisitos()->first();
        if ($requisito) {
            $pdf = new Dompdf;
            $pdf->loadHtml('<h1>Documento ficticio QA</h1><p>Sin valor legal. No contiene datos de agricultores reales.</p>');
            $pdf->render();
            Storage::disk('local')->put('qa/evidencia-ficticia.pdf', $pdf->output());
            DocumentoRequisito::create(['user_id' => $agricultor->id, 'requisito_roadmap_id' => $requisito->id, 'titulo' => 'Ejemplo ficticio', 'nombre_original' => 'evidencia-ficticia.pdf', 'ruta_archivo' => 'qa/evidencia-ficticia.pdf', 'mime_type' => 'application/pdf', 'tamano_bytes' => strlen($pdf->output()), 'fecha_vencimiento' => now()->addDays(7)]);
        }
        foreach (['Caso ficticio atendido', 'Caso ficticio pendiente'] as $i => $asunto) {
            $caso = $soporte->crear($agricultor, ['tema' => 'app', 'asunto' => $asunto, 'cuerpo' => 'Solicito orientación para organizar mis evidencias ficticias.', 'identificador_envio' => (string) Str::uuid(), 'documentos' => []]);
            if ($i === 0) {
                $soporte->asignar($usuarios['administrador'], $caso, $usuarios['asesor']->id, $caso->revision, 'Demostración QA');
                $caso->refresh();
                $soporte->responder($usuarios['asesor'], $caso, ['cuerpo' => 'Revisa la sección Mi roadmap para organizar tus copias ficticias.', 'identificador_envio' => (string) Str::uuid(), 'revision' => $caso->revision]);
                $caso->refresh();
                $soporte->estado($usuarios['asesor'], $caso, 'resuelto', $caso->revision, 'Orientación ficticia explicada.');
            } else {
                $caso->forceFill(['created_at' => now()->subDays(3), 'ultima_actividad_en' => now()->subDays(3)])->saveQuietly();
            }
        }
        SolicitudDerecho::create(['codigo' => (string) Str::uuid(), 'user_id' => $agricultor->id, 'tipo' => 'acceso', 'detalle' => 'Solicito una copia de mis datos ficticios para comprobar el canal.']);
        $this->info('Demostración QA preparada. Usuarios @demo.invalid; contraseña en secreto temporal fuera de Git.');

        return self::SUCCESS;
    }
}
