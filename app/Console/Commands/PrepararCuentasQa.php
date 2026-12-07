<?php

namespace App\Console\Commands;

use App\Enums\RolUsuario;
use App\Models\Certificacion;
use App\Models\DocumentoRequisito;
use App\Models\OrganizacionProductora;
use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\SolicitudSoporte;
use App\Models\User;
use App\Services\Certificaciones\CatalogoCertificaciones;
use App\Services\Privacidad\AvisoPrivacidad;
use App\Services\Roadmap\RoadmapRuleEngine;
use App\Support\CorreosSinteticos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PrepararCuentasQa extends Command
{
    public const RUTA_CANARY = 'canary/agroruta-qa-canary.pdf';

    protected $signature = 'qa:preparar {--load-users=10 : Cantidad de cuentas sintéticas de carga k6 (0-30)}';

    protected $description = 'Prepara de forma idempotente cuentas de QA (@qa.agroruta.test), predio, documentos y archivo canary sin interferir con usuarios reales';

    public function handle(AvisoPrivacidad $aviso, RoadmapRuleEngine $engine, CatalogoCertificaciones $certificaciones): int
    {
        if (! (bool) config('monitoring.qa_accounts_enabled')) {
            $this->error('qa:preparar bloqueado (requiere QA_ACCOUNTS_ENABLED=true).');

            return self::FAILURE;
        }

        $password = trim((string) config('monitoring.qa_synthetic_password'));
        if (strlen($password) < 16) {
            $this->error('Configura QA_SYNTHETIC_PASSWORD con al menos 16 caracteres.');

            return self::FAILURE;
        }

        $dominio = CorreosSinteticos::dominioQa();
        $loadUsers = max(0, min(30, (int) $this->option('load-users')));

        $roles = [
            'agricultor' => ['name' => '[QA] Agricultor Sintetico', 'email' => "qa.agricultor@{$dominio}", 'rol' => RolUsuario::Agricultor],
            'asesor' => ['name' => '[QA] Asesor Sintetico', 'email' => "qa.asesor@{$dominio}", 'rol' => RolUsuario::Asesor],
            'administrador' => ['name' => '[QA] Admin Sintetico', 'email' => "qa.admin@{$dominio}", 'rol' => RolUsuario::Administrador],
        ];

        $usuarios = [];
        foreach ($roles as $clave => $meta) {
            $usuarios[$clave] = $this->asegurarUsuario($meta['email'], $meta['name'], $meta['rol'], $password, $aviso);
        }

        $agricultor = $usuarios['agricultor'];
        $predio = $this->asegurarPredio($agricultor, '[QA] Parcela Sintetica Piura', $engine);
        $this->asegurarCertificacion($agricultor, $predio, $certificaciones);
        [$canaryDoc, $canarySha256] = $this->asegurarCanary($agricultor, $predio);

        for ($i = 1; $i <= $loadUsers; $i++) {
            $correo = "qa.carga.{$i}@{$dominio}";
            $loadUser = $this->asegurarUsuario($correo, "[QA] Productor Carga {$i}", RolUsuario::Agricultor, $password, $aviso);
            $this->asegurarPredio($loadUser, "[QA] Parcela Carga {$i}", $engine);
        }

        $resumen = [
            'status' => 'ok',
            'qa_domain' => $dominio,
            'canary_document_id' => $canaryDoc->id,
            'canary_path' => $canaryDoc->ruta_archivo,
            'canary_sha256' => $canarySha256,
            'qa_users_total' => User::query()->where('email', 'like', "%@{$dominio}")->count(),
            'real_users_total' => User::query()->where('email', 'not like', "%@{$dominio}")->count(),
            'counts' => [
                'users' => User::query()->count(),
                'predios' => Predio::query()->count(),
                'requisitos_roadmap' => RequisitoRoadmap::query()->count(),
                'documentos_requisito' => DocumentoRequisito::query()->count(),
                'certificaciones' => Certificacion::query()->count(),
                'solicitudes_soporte' => SolicitudSoporte::query()->count(),
            ],
            'load_users' => $loadUsers,
        ];

        $this->line(json_encode($resumen, JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }

    private function asegurarUsuario(string $email, string $name, RolUsuario $rol, string $password, AvisoPrivacidad $aviso): User
    {
        if (! CorreosSinteticos::esCuentaQa($email)) {
            throw new \InvalidArgumentException("Intento bloqueado de modificar una cuenta fuera del dominio QA: {$email}");
        }

        $usuario = User::query()->firstOrNew(['email' => $email]);
        $usuario->forceFill([
            'name' => $name,
            'password' => $password,
            'rol' => $rol,
            'estado_cuenta' => 'activo',
            'email_verified_at' => $usuario->email_verified_at ?? now(),
        ])->save();

        if (! $aviso->vigente($usuario)) {
            $aviso->registrar($usuario, true);
        }

        return $usuario;
    }

    private function asegurarPredio(User $usuario, string $nombreUnidad, RoadmapRuleEngine $engine): Predio
    {
        $predio = Predio::query()
            ->where('user_id', $usuario->id)
            ->where('nombre_unidad', $nombreUnidad)
            ->first();

        if (! $predio instanceof Predio) {
            $predio = DB::transaction(function () use ($usuario, $nombreUnidad, $engine): Predio {
                $creado = Predio::create([
                    'user_id' => $usuario->id,
                    'nombre_unidad' => $nombreUnidad,
                    'cultivo' => 'Mango',
                    'variedad' => 'Edward',
                    'hectareas' => 2.5,
                    'departamento' => 'Piura',
                    'provincia' => 'Morropón',
                    'distrito' => 'Chulucanas',
                    'mercado_destino' => 'USA - Estados Unidos (USDA / APHIS)',
                    'pais_origen_codigo' => 'PE',
                    'pais_destino_codigo' => 'US',
                    'presentacion' => 'fresco',
                    'uso_producto' => 'consumo',
                    'perfil_comprador' => 'Importador comercial estadounidense',
                    'perfil_comprador_codigo' => 'US_IMPORTER',
                ]);

                foreach ($engine->generate($creado) as $etapa) {
                    RequisitoRoadmap::create([
                        'predio_id' => $creado->id,
                        'visible_en_roadmap' => true,
                        ...$etapa,
                    ]);
                }

                return $creado;
            });
        }

        return $predio;
    }

    private function asegurarCertificacion(User $usuario, Predio $predio, CatalogoCertificaciones $certificaciones): void
    {
        $org = OrganizacionProductora::query()->firstOrCreate(
            ['user_id' => $usuario->id, 'nombre' => '[QA] Asociacion Sintetica'],
            ['tipo' => 'asociacion'],
        );

        $cert = Certificacion::query()->firstOrCreate(
            ['organizacion_productora_id' => $org->id, 'predio_id' => $predio->id, 'codigo' => 'BPA-SENASA'],
            [
                'nombre' => '[QA] Preparacion BPA Sintetica',
                'alcance' => ['nota' => 'Escenario sintético de QA sin valor oficial.'],
            ],
        );

        if (! $cert->pasos()->exists()) {
            $certificaciones->crearPasos($cert);
        }
    }

    /** @return array{0: DocumentoRequisito, 1: string} */
    private function asegurarCanary(User $agricultor, Predio $predio): array
    {
        $ruta = self::RUTA_CANARY;
        $contenido = "%PDF-1.4\n1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 300 144] /Contents 4 0 R >> endobj\n4 0 obj << /Length 54 >> stream\nBT /F1 12 Tf 24 72 Td (AgroRuta QA Canary Integrity PDF) Tj ET\nendstream endobj\nxref\n0 5\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000199 00000 n \ntrailer << /Size 5 /Root 1 0 R >>\nstartxref\n303\n%%EOF\n";

        if (! Storage::disk('local')->exists($ruta)) {
            Storage::disk('local')->put($ruta, $contenido);
        }

        $bytesActuales = (string) Storage::disk('local')->get($ruta);
        $sha256 = hash('sha256', $bytesActuales);

        $requisito = $predio->requisitos()->orderBy('id')->firstOrFail();
        $doc = DocumentoRequisito::query()->firstOrCreate(
            ['user_id' => $agricultor->id, 'ruta_archivo' => $ruta],
            [
                'requisito_roadmap_id' => $requisito->id,
                'titulo' => '[QA] Documento Canary Integridad',
                'nombre_original' => 'agroruta-qa-canary.pdf',
                'mime_type' => 'application/pdf',
                'tamano_bytes' => strlen($bytesActuales),
                'sin_vencimiento' => true,
            ],
        );

        return [$doc, $sha256];
    }
}
