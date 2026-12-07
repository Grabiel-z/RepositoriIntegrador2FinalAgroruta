<?php

namespace Database\Seeders;

use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use App\Models\VersionRequisito;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoadmapCatalogSeeder::class);

        $user = User::firstOrCreate(
            ['email' => 'productor@campo.pe'],
            [
                'name' => 'Juan Carlos Mendoza',
                'dni' => '45892134',
                'telefono' => '+51 969 123 456',
                'unidad_productiva' => 'Fundo Los Algarrobos',
                'distrito' => 'Chulucanas',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Usuario de Prueba B (para pruebas cruzadas e IDOR)
        $userB = User::firstOrCreate(
            ['email' => 'demo.segundo@campo.pe'],
            [
                'name' => 'Carlos Alberto Benites',
                'dni' => '71234567',
                'telefono' => '+51 978 654 321',
                'unidad_productiva' => 'Finca El Valle - Parcela San Isidro',
                'distrito' => 'Tambogrande',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // Usuario Inspector SENASA
        User::firstOrCreate(
            ['email' => 'inspector@senasa.gob.pe'],
            [
                'name' => 'Ing. Marcos Saldarriaga',
                'dni' => '08923412',
                'telefono' => '+51 944 888 111',
                'unidad_productiva' => 'Dirección Ejecutiva SENASA Piura',
                'distrito' => 'Piura',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $predio = Predio::firstOrCreate(
            [
                'user_id' => $user->id,
                'nombre_unidad' => 'Fundo Los Algarrobos - Parcela B',
            ],
            [
                'cultivo' => 'Mango',
                'variedad' => 'Kent',
                'hectareas' => 3.00,
                'departamento' => 'Piura',
                'provincia' => 'Morropón',
                'distrito' => 'Chulucanas',
                'mercado_destino' => 'USA - Estados Unidos (USDA / APHIS)',
                'perfil_comprador' => 'Importador comercial estadounidense',
            ]
        );

        $predioB = Predio::firstOrCreate(
            [
                'user_id' => $userB->id,
                'nombre_unidad' => 'Finca El Valle - Parcela San Isidro',
            ],
            [
                'cultivo' => 'Mango',
                'variedad' => 'Haden',
                'hectareas' => 4.00,
                'departamento' => 'Piura',
                'provincia' => 'Piura',
                'distrito' => 'Tambogrande',
                'mercado_destino' => 'Unión Europea & Reino Unido (Tesco / Supermercados Retail)',
                'perfil_comprador' => 'Supermercado Británico Tesco (GLOBALG.A.P. IFA v6 + GRASP + TESCO Nurture)',
            ]
        );

        $requisitos = [
            [
                'codigo_tramite' => 'PREDIO-PERFIL',
                'nombre' => 'Perfil y Predio Agrícola (Ficha Catastral Rural / SUNARP)',
                'categoria' => 'legal',
                'estado' => 'completado',
                'dependencia_codigo' => null,
                'fecha_limite' => null,
                'costo_calculado' => 75.00,
                'documento_adjunto' => 'partida_registral_sunarp.pdf',
            ],
            [
                'codigo_tramite' => 'SNS-024',
                'nombre' => 'Certificación de Lugar de Producción (CLP SENASA)',
                'categoria' => 'legal',
                'estado' => 'en_revision',
                'dependencia_codigo' => null,
                'fecha_limite' => null,
                'costo_calculado' => 190.50,
                'documento_adjunto' => 'constancia_inspeccion.pdf',
            ],
            [
                'codigo_tramite' => 'GLOBALGAP-IFA',
                'nombre' => 'Certificación Privada IFA v6 (GLOBALG.A.P.)',
                'categoria' => 'comercial',
                'estado' => 'en_proceso',
                'dependencia_codigo' => null,
                'fecha_limite' => null,
                'costo_calculado' => 450.00,
                'documento_adjunto' => 'auditoria_previa_bpa.pdf',
            ],
            [
                'codigo_tramite' => 'COSECHA-PTE',
                'nombre' => 'Cosecha y Envío a Planta de Tratamiento Empaque (PTE)',
                'categoria' => 'destino',
                'estado' => 'bloqueado',
                'dependencia_codigo' => 'SNS-024',
                'fecha_limite' => null,
                'costo_calculado' => 65.00,
                'documento_adjunto' => null,
            ],
        ];

        foreach ($requisitos as $req) {
            RequisitoRoadmap::updateOrCreate(
                [
                    'predio_id' => $predio->id,
                    'codigo_tramite' => $req['codigo_tramite'],
                ],
                $req
            );
        }

        foreach ($requisitos as $req) {
            RequisitoRoadmap::updateOrCreate(
                [
                    'predio_id' => $predioB->id,
                    'codigo_tramite' => $req['codigo_tramite'],
                ],
                [
                    ...$req,
                    'predio_id' => $predioB->id,
                    'costo_calculado' => $req['codigo_tramite'] === 'SNS-024' ? 215.50 : $req['costo_calculado'],
                ]
            );
        }

        // Add-ons específicos para Predio B (Tesco Reino Unido)
        $requisitosTesco = [
            [
                'codigo_tramite' => 'GRASP',
                'nombre' => 'Evaluación de Prácticas Sociales (GRASP Add-on)',
                'categoria' => 'comercial',
                'estado' => 'en_proceso',
                'dependencia_codigo' => 'GLOBALGAP-IFA',
                'fecha_limite' => null,
                'costo_calculado' => 180.00,
                'documento_adjunto' => 'checklist_social_trabajadores.pdf',
            ],
            [
                'codigo_tramite' => 'TESCO-NURTURE',
                'nombre' => 'Módulo de Fitosanitarios TESCO Nurture (Lista PPPL)',
                'categoria' => 'comercial',
                'estado' => 'en_proceso',
                'dependencia_codigo' => 'GLOBALGAP-IFA',
                'fecha_limite' => null,
                'costo_calculado' => 220.00,
                'documento_adjunto' => 'registro_pppl_agroquimicos.pdf',
            ],
        ];

        foreach ($requisitosTesco as $reqTesco) {
            RequisitoRoadmap::updateOrCreate(
                [
                    'predio_id' => $predioB->id,
                    'codigo_tramite' => $reqTesco['codigo_tramite'],
                ],
                [
                    ...$reqTesco,
                    'predio_id' => $predioB->id,
                ]
            );
        }

        $versiones = VersionRequisito::with(['catalogoRequisito', 'fuenteRegulatoria'])
            ->get()
            ->keyBy(fn (VersionRequisito $version) => $version->catalogoRequisito->codigo);

        RequisitoRoadmap::query()->each(function (RequisitoRoadmap $requisito) use ($versiones): void {
            /** @var VersionRequisito|null $version */
            $version = $versiones->get($requisito->codigo_tramite);

            if (! $version) {
                return;
            }

            $requisito->update([
                'version_requisito_id' => $version->id,
                'origen_regla' => [
                    'catalogo_codigo' => $version->catalogoRequisito->codigo,
                    'version' => $version->version,
                    'tipo_regla' => $version->tipo_regla,
                    'explicacion' => $version->explicacion,
                    'fuente' => $version->fuenteRegulatoria ? [
                        'autoridad' => $version->fuenteRegulatoria->autoridad,
                        'titulo' => $version->fuenteRegulatoria->titulo,
                        'url' => $version->fuenteRegulatoria->url,
                        'estado_revision' => $version->fuenteRegulatoria->estado_revision,
                    ] : null,
                ],
            ]);
        });
    }
}
