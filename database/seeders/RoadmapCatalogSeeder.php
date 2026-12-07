<?php

namespace Database\Seeders;

use App\Models\CatalogoRequisito;
use App\Models\FuenteRegulatoria;
use App\Models\VersionRequisito;
use Illuminate\Database\Seeder;

class RoadmapCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            'SENASA-VUCE' => [
                'autoridad' => 'SENASA',
                'titulo' => 'VUCE – procedimientos SNS022, SNS024 y SNS029',
                'url' => 'https://www.senasa.gob.pe/senasa/vuce/',
                'estado_revision' => 'vigente',
                'alcance' => ['pais_origen' => 'PE', 'tipo' => 'tramites_senasa'],
            ],
            'SENASA-SNS024' => [
                'autoridad' => 'SENASA / Plataforma del Estado Peruano',
                'titulo' => 'Certificación fitosanitaria de lugares de producción (SNS-024)',
                'url' => 'https://www.gob.pe/institucion/senasa/pages/10095-obtener-certificacion-fitosanitaria-de-lugares-de-produccion',
                'estado_revision' => 'vigente',
                'alcance' => ['pais_origen' => 'PE', 'tipo' => 'certificacion_lugar_produccion'],
            ],
            'SENASA-EXPORTACION' => [
                'autoridad' => 'SENASA',
                'titulo' => 'Consulta de requisitos sanitarios para importación, exportación y tránsito',
                'url' => 'https://www.senasa.gob.pe/senasa/importaciones-exportacion-y-transito-internacional/',
                'estado_revision' => 'vigente',
                'alcance' => ['pais_origen' => 'PE', 'tipo' => 'consulta_por_producto_destino'],
            ],
            'APHIS-ACIR' => [
                'autoridad' => 'USDA APHIS',
                'titulo' => 'Agricultural Commodity Import Requirements',
                'url' => 'https://direct.aphis.usda.gov/plant-imports/how-to-import',
                'estado_revision' => 'vigente',
                'alcance' => ['pais_destino' => 'US', 'tipo' => 'requisitos_importacion'],
            ],
            'GOVUK-IMPORTS' => [
                'autoridad' => 'GOV.UK / APHA',
                'titulo' => 'Importing fruit and vegetables to Great Britain',
                'url' => 'https://www.gov.uk/government/publications/importing-fruit-and-vegetables/importing-fruit-and-vegetables',
                'estado_revision' => 'vigente',
                'alcance' => ['pais_destino' => 'GB', 'tipo' => 'requisitos_importacion'],
            ],
            'EU-PLANT-HEALTH' => [
                'autoridad' => 'Comisión Europea',
                'titulo' => 'Comercio de plantas y productos vegetales desde países no pertenecientes a la UE',
                'url' => 'https://food.ec.europa.eu/plants/plant-health-and-biosecurity/trade-plants-plant-products-non-eu-countries_en',
                'estado_revision' => 'vigente',
                'alcance' => ['pais_destino' => 'EU', 'tipo' => 'requisitos_importacion'],
            ],
            'GLOBALGAP-IFA-V6' => [
                'autoridad' => 'GLOBALG.A.P.',
                'titulo' => 'Integrated Farm Assurance for Fruit and Vegetables v6',
                'url' => 'https://documents.globalgap.org/documents/230414_IFA_guideline_FV_v6_0_Apr23_en.pdf',
                'estado_revision' => 'por_revisar',
                'alcance' => ['tipo' => 'requisito_comercial'],
            ],
            'BUYER-CONTRACT' => [
                'autoridad' => 'Comprador comercial',
                'titulo' => 'Especificación o contrato comercial del comprador',
                'url' => null,
                'estado_revision' => 'por_revisar',
                'alcance' => ['tipo' => 'requisito_comercial'],
            ],
        ];

        foreach ($sources as $code => $source) {
            if (FuenteRegulatoria::where('codigo', $code)->where('gestion_administrativa', true)->exists()) {
                continue;
            }
            FuenteRegulatoria::updateOrCreate(
                ['codigo' => $code],
                [...$source, 'verificada_en' => '2026-10-30'],
            );
        }

        $this->seedRule('PREDIO-PERFIL', 'Perfil de exportación del predio', 'legal', 'SENASA-EXPORTACION', [
            'tipo_regla' => 'oficial_base',
            'estado_catalogo' => 'activo',
            'condiciones' => [],
            'dependencias' => [],
            'evidencias_esperadas' => ['cultivo', 'variedad', 'presentacion', 'uso_producto', 'pais_destino_codigo', 'campana'],
            'explicacion' => 'Completa el perfil mínimo de exportación que permite consultar requisitos por producto y destino.',
            'estado_inicial' => 'completado',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'estimado', 'moneda' => 'PEN', 'monto_fijo' => 75.00, 'requiere_revision' => true],
        ]);

        $this->seedRule('DESTINO-CONSULTA-VIGENTE', 'Consulta vigente de requisitos del destino', 'legal', 'SENASA-EXPORTACION', [
            'tipo_regla' => 'oficial_base',
            'estado_catalogo' => 'activo',
            'condiciones' => [],
            'dependencias' => ['PREDIO-PERFIL'],
            'evidencias_esperadas' => ['consulta_por_producto_origen_destino', 'fecha_consulta', 'fuente_oficial'],
            'explicacion' => 'Antes de tratar un requisito como obligatorio, se debe guardar una consulta oficial vigente para el producto, origen y destino.',
            'estado_inicial' => 'en_proceso',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'no_disponible'],
        ]);

        $this->seedRule('US-ACIR-EDWARD', 'Confirma la admisibilidad de tu mango en EE. UU.', 'legal', 'APHIS-ACIR', [
            'tipo_regla' => 'oficial_base',
            'estado_catalogo' => 'activo',
            'condiciones' => ['cultivos' => ['Mango'], 'variedades' => ['Edward'], 'presentaciones' => ['fresco'], 'destinos' => ['US']],
            'dependencias' => ['DESTINO-CONSULTA-VIGENTE'],
            'evidencias_esperadas' => ['consulta_acir', 'consulta_senasa', 'ficha_producto_exportacion'],
            'explicacion' => 'Consulta ACIR de USDA APHIS para mango fresco de Perú. La fuente pública debe revisarse antes de tratar un requisito técnico como aplicable a tu campaña.',
            'estado_inicial' => 'en_revision',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'no_disponible'],
        ]);

        $this->seedRule('SNS-024', 'Verifica la certificación del lugar de producción (SNS-024)', 'legal', 'SENASA-SNS024', [
            'tipo_regla' => 'oficial_condicional',
            'estado_catalogo' => 'activo',
            'condiciones' => ['cultivos' => ['Mango'], 'variedades' => ['Edward'], 'presentaciones' => ['fresco'], 'destinos' => ['US']],
            'dependencias' => ['US-ACIR-EDWARD'],
            'evidencias_esperadas' => ['solicitud_sns024', 'croquis_predio', 'practicas_fitosanitarias', 'comprobante_pago', 'certificado_lugar_produccion'],
            'explicacion' => 'SNS-024 es el procedimiento de SENASA para certificación de lugares de producción. Confirma con SENASA y la consulta vigente que corresponde a Mango Edward fresco con destino EE. UU. antes de iniciar el trámite.',
            'estado_inicial' => 'en_revision',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'no_disponible'],
        ]);

        $this->seedRule('COSECHA-PTE', 'Cosecha y envío a planta de tratamiento/empaque', 'destino', 'SENASA-EXPORTACION', [
            'tipo_regla' => 'oficial_condicional',
            'estado_catalogo' => 'activo',
            'condiciones' => ['cultivos' => ['Mango'], 'variedades' => ['Edward'], 'presentaciones' => ['fresco'], 'destinos' => ['US']],
            'dependencias' => ['SNS-024'],
            'evidencias_esperadas' => ['identificacion_lote', 'registro_traslado', 'planta_asociada'],
            'explicacion' => 'La habilitación depende de confirmar el cumplimiento de la certificación del lugar de producción y las condiciones aplicables de la planta.',
            'estado_inicial' => 'bloqueado',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'estimado', 'moneda' => 'PEN', 'monto_fijo' => 65.00, 'requiere_revision' => true],
        ]);

        $this->seedRule('SNS-029', 'Certificación de planta de tratamiento/empaque', 'destino', 'SENASA-VUCE', [
            'tipo_regla' => 'oficial_condicional',
            'estado_catalogo' => 'pendiente_confirmacion',
            'condiciones' => ['cultivos' => ['Mango'], 'variedades' => ['Edward'], 'presentaciones' => ['fresco'], 'destinos' => ['US']],
            'dependencias' => ['SNS-024'],
            'evidencias_esperadas' => ['certificado_planta_vigente', 'planta_asociada'],
            'explicacion' => 'Solo se activará cuando la consulta de destino confirme la exigencia y se conozca si la planta pertenece al productor o a un tercero.',
            'estado_inicial' => 'en_proceso',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'no_disponible'],
        ]);

        $this->seedRule('SNS-022', 'Certificado fitosanitario de exportación por envío', 'legal', 'SENASA-VUCE', [
            'tipo_regla' => 'oficial_condicional',
            'estado_catalogo' => 'pendiente_confirmacion',
            'condiciones' => ['cultivos' => ['Mango'], 'variedades' => ['Edward'], 'presentaciones' => ['fresco'], 'destinos' => ['US']],
            'dependencias' => ['DESTINO-CONSULTA-VIGENTE'],
            'evidencias_esperadas' => ['solicitud_vuce', 'inspeccion_envio', 'certificado_fitosanitario'],
            'explicacion' => 'Corresponde a un envío específico y se habilitará cuando AgroRuta incluya la gestión de lotes y exportaciones.',
            'estado_inicial' => 'en_proceso',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'no_disponible'],
        ]);

        $this->seedRule('GLOBALGAP-IFA', 'Certificación privada IFA v6 (GLOBALG.A.P.)', 'comercial', 'GLOBALGAP-IFA-V6', [
            'tipo_regla' => 'comercial_condicional',
            'estado_catalogo' => 'pendiente_confirmacion',
            'condiciones' => ['cultivos' => ['Mango'], 'variedades' => ['Edward'], 'presentaciones' => ['fresco'], 'destinos' => ['US'], 'perfiles_comprador' => ['US_IMPORTER']],
            'dependencias' => [],
            'evidencias_esperadas' => ['exigencia_comprador', 'plan_auditoria', 'certificado_si_aplica'],
            'explicacion' => 'Solo se activa si el comprador comercial entrega una exigencia vigente que solicite esta certificación. No es una obligación estatal automática de EE. UU.',
            'estado_inicial' => 'en_proceso',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'estimado', 'moneda' => 'PEN', 'monto_fijo' => 450.00, 'requiere_revision' => true],
        ]);

        $this->seedRule('GRASP', 'Evaluación de prácticas sociales (GRASP)', 'comercial', 'GLOBALGAP-IFA-V6', [
            'tipo_regla' => 'comercial_condicional',
            'estado_catalogo' => 'activo',
            'condiciones' => ['perfiles_comprador' => ['UK_RETAIL']],
            'dependencias' => ['GLOBALGAP-IFA'],
            'evidencias_esperadas' => ['exigencia_comprador', 'checklist_social', 'auditoria'],
            'explicacion' => 'Se propone por el perfil comercial de retail del Reino Unido y debe respaldarse con la exigencia vigente del comprador.',
            'estado_inicial' => 'en_proceso',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'estimado', 'moneda' => 'PEN', 'monto_fijo' => 180.00, 'requiere_revision' => true],
        ]);

        $this->seedRule('SMETA', 'Auditoría ética SMETA', 'comercial', 'BUYER-CONTRACT', [
            'tipo_regla' => 'comercial_condicional',
            'estado_catalogo' => 'activo',
            'condiciones' => ['perfiles_comprador' => ['EU_SUSTAINABLE']],
            'dependencias' => [],
            'evidencias_esperadas' => ['exigencia_comprador', 'autoevaluacion', 'auditoria'],
            'explicacion' => 'Solo aplica cuando el comprador o contrato exige una auditoría ética; no es un requisito fitosanitario estatal.',
            'estado_inicial' => 'en_proceso',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'estimado', 'moneda' => 'PEN', 'monto_fijo' => 380.00, 'requiere_revision' => true],
        ]);

        $this->seedRule('RAINFOREST', 'Certificación de sostenibilidad Rainforest Alliance', 'comercial', 'BUYER-CONTRACT', [
            'tipo_regla' => 'comercial_condicional',
            'estado_catalogo' => 'activo',
            'condiciones' => ['perfiles_comprador' => ['EU_SUSTAINABLE']],
            'dependencias' => [],
            'evidencias_esperadas' => ['exigencia_comprador', 'plan_gestion_ambiental', 'certificado_si_aplica'],
            'explicacion' => 'Solo aplica si el programa comercial o el comprador exige esta certificación de sostenibilidad.',
            'estado_inicial' => 'en_proceso',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'estimado', 'moneda' => 'PEN', 'monto_fijo' => 480.00, 'requiere_revision' => true],
        ]);

        $this->seedRule('TESCO-NURTURE', 'Exigencia comercial específica del comprador', 'comercial', 'BUYER-CONTRACT', [
            'tipo_regla' => 'comercial_condicional',
            'estado_catalogo' => 'deshabilitado',
            'condiciones' => ['perfiles_comprador' => ['UK_RETAIL']],
            'dependencias' => ['GLOBALGAP-IFA'],
            'evidencias_esperadas' => ['especificacion_comprador_vigente'],
            'explicacion' => 'No se activa hasta disponer de una especificación vigente del comprador que confirme su alcance.',
            'estado_inicial' => 'en_proceso',
            'plazo_referencial_dias' => null,
            'configuracion_costo' => ['tipo' => 'no_disponible'],
        ]);
    }

    /** @param array<string, mixed> $version */
    private function seedRule(string $code, string $name, string $category, string $sourceCode, array $version): void
    {
        $catalog = CatalogoRequisito::where('codigo', $code)->where('gestion_administrativa', true)->first() ?? CatalogoRequisito::updateOrCreate(
            ['codigo' => $code],
            ['nombre' => $name, 'categoria' => $category, 'activo' => true],
        );

        $sourceId = FuenteRegulatoria::where('codigo', $sourceCode)->value('id');

        if (VersionRequisito::where('catalogo_requisito_id', $catalog->id)->where('version', '2026.1')->where('gestion_administrativa', true)->exists()) {
            return;
        }

        VersionRequisito::updateOrCreate(
            ['catalogo_requisito_id' => $catalog->id, 'version' => '2026.1'],
            [
                ...$version,
                ...$this->routeFor($code),
                'documentos_organizacion' => $this->documentsFor($code, $version['evidencias_esperadas'] ?? []),
                'instruccion_productor' => $this->instructionFor($code),
                'fuente_regulatoria_id' => $sourceId,
                'vigente_desde' => now()->startOfYear()->toDateString(),
            ],
        );
    }

    /**
     * Cada requisito es un paso dentro de la ruta para exportar. Las etapas
     * ordenan la experiencia del productor sin declarar que AgroRuta emite o
     * aprueba certificados.
     *
     * @return array<string, int|string>
     */
    private function routeFor(string $code): array
    {
        return match ($code) {
            'PREDIO-PERFIL' => [
                'etapa_codigo' => 'PREPARAR_PREDIO',
                'etapa_nombre' => '1. Prepara tu predio',
                'etapa_descripcion' => 'Completa los datos de producción antes de iniciar cualquier trámite.',
                'orden_etapa' => 1,
                'orden_paso' => 1,
            ],
            'DESTINO-CONSULTA-VIGENTE' => [
                'etapa_codigo' => 'PREPARAR_PREDIO',
                'etapa_nombre' => '1. Prepara tu predio',
                'etapa_descripcion' => 'Completa los datos de producción antes de iniciar cualquier trámite.',
                'orden_etapa' => 1,
                'orden_paso' => 2,
            ],
            'US-ACIR-EDWARD', 'SNS-024', 'SNS-029' => [
                'etapa_codigo' => 'REQUISITOS_FITOSANITARIOS',
                'etapa_nombre' => '2. Cumple los requisitos fitosanitarios',
                'etapa_descripcion' => 'Prepara la información que corresponde al lugar de producción y la entidad oficial.',
                'orden_etapa' => 2,
                'orden_paso' => match ($code) {
                    'US-ACIR-EDWARD' => 1,
                    'SNS-024' => 2,
                    default => 3,
                },
            ],
            'COSECHA-PTE' => [
                'etapa_codigo' => 'COSECHA_Y_EMPAQUE',
                'etapa_nombre' => '3. Prepara cosecha y empaque',
                'etapa_descripcion' => 'Organiza la trazabilidad del lote y la coordinación con la planta.',
                'orden_etapa' => 3,
                'orden_paso' => 1,
            ],
            'SNS-022' => [
                'etapa_codigo' => 'PREPARAR_ENVIO',
                'etapa_nombre' => '4. Prepara el envío',
                'etapa_descripcion' => 'Revisa lo que corresponde al envío específico antes de exportar.',
                'orden_etapa' => 4,
                'orden_paso' => 1,
            ],
            'GLOBALGAP-IFA', 'GRASP', 'SMETA', 'RAINFOREST', 'TESCO-NURTURE' => [
                'etapa_codigo' => 'REQUISITOS_COMPRADOR',
                'etapa_nombre' => '5. Cumple lo que pide tu comprador',
                'etapa_descripcion' => 'Estos requisitos comerciales solo aplican cuando el comprador o contrato los solicita.',
                'orden_etapa' => 5,
                'orden_paso' => match ($code) {
                    'GLOBALGAP-IFA' => 1,
                    'GRASP' => 2,
                    'SMETA' => 3,
                    'RAINFOREST' => 4,
                    default => 5,
                },
            ],
            default => [
                'etapa_codigo' => 'OTROS_REQUISITOS',
                'etapa_nombre' => 'Otros requisitos',
                'etapa_descripcion' => 'Revisa este paso antes de continuar tu preparación para exportar.',
                'orden_etapa' => 99,
                'orden_paso' => 99,
            ],
        };
    }

    /**
     * Lista para que el productor organice sus archivos. No sustituye la
     * confirmación de documentos exigidos en el trámite oficial vigente.
     *
     * @param  array<int, mixed>  $evidences
     * @return array<int, array{codigo: string, nombre: string, detalle: string, nivel: string}>
     */
    private function documentsFor(string $code, array $evidences): array
    {
        if ($code === 'US-ACIR-EDWARD') {
            return [
                [
                    'codigo' => 'consulta_acir',
                    'nombre' => 'Resultado de consulta ACIR de USDA APHIS',
                    'detalle' => 'Guarda el resultado para mango fresco, origen Perú y destino Estados Unidos. Es la referencia para identificar las condiciones vigentes de ingreso.',
                    'nivel' => 'principal',
                ],
                [
                    'codigo' => 'consulta_senasa',
                    'nombre' => 'Consulta de requisitos de exportación en SENASA',
                    'detalle' => 'Guarda la consulta de SENASA para el mismo producto, origen y destino; compárala con la consulta de APHIS.',
                    'nivel' => 'principal',
                ],
                [
                    'codigo' => 'ficha_producto_exportacion',
                    'nombre' => 'Ficha de tu producto para la consulta',
                    'detalle' => 'Registra Mango, variedad Edward, presentación fresco, origen Perú, destino EE. UU. y campaña. Así podrás demostrar qué consulta realizaste.',
                    'nivel' => 'principal',
                ],
                [
                    'codigo' => 'confirmacion_exportador',
                    'nombre' => 'Confirmación del exportador o importador',
                    'detalle' => 'Si trabajas con uno, guarda su correo o indicación escrita sobre el programa y la planta que usarán.',
                    'nivel' => 'condicional',
                ],
            ];
        }

        if ($code === 'SNS-024') {
            return [
                [
                    'codigo' => 'solicitud_sns024',
                    'nombre' => 'Solicitud SNS-024 registrada',
                    'detalle' => 'Con RUC, se presenta por VUCE. Sin RUC, SENASA indica la vía presencial. Guarda la solicitud o constancia de registro.',
                    'nivel' => 'principal',
                ],
                [
                    'codigo' => 'croquis_predio',
                    'nombre' => 'Croquis de caminos y vías de comunicación',
                    'detalle' => 'Es uno de los documentos publicados por SENASA para solicitar la certificación del lugar de producción.',
                    'nivel' => 'principal',
                ],
                [
                    'codigo' => 'practicas_fitosanitarias',
                    'nombre' => 'Descripción de prácticas fitosanitarias del campo',
                    'detalle' => 'Describe las prácticas habituales de control de plagas que realizas en el predio, según la publicación de SENASA.',
                    'nivel' => 'principal',
                ],
                [
                    'codigo' => 'comprobante_pago',
                    'nombre' => 'Comprobante de pago',
                    'detalle' => 'Guarda el voucher. La tasa debe confirmarse en la fuente vigente antes de pagar.',
                    'nivel' => 'principal',
                ],
                [
                    'codigo' => 'certificado_lugar_produccion',
                    'nombre' => 'Certificado del lugar de producción',
                    'detalle' => 'Guárdalo cuando SENASA lo emita luego de la evaluación e inspección.',
                    'nivel' => 'principal',
                ],
                [
                    'codigo' => 'informe_inspeccion',
                    'nombre' => 'Informe o constancia de inspección',
                    'detalle' => 'Guárdalo cuando sea emitido durante la inspección.',
                    'nivel' => 'condicional',
                ],
            ];
        }

        $documents = [
            'cultivo' => ['nombre' => 'Datos del cultivo', 'detalle' => 'Guarda información que identifique el cultivo que vas a exportar.'],
            'variedad' => ['nombre' => 'Variedad del cultivo', 'detalle' => 'Registra la variedad declarada para tu producción.'],
            'presentacion' => ['nombre' => 'Presentación del producto', 'detalle' => 'Indica si el producto se exportará fresco, congelado o procesado.'],
            'uso_producto' => ['nombre' => 'Uso del producto', 'detalle' => 'Guarda el dato de uso declarado para el producto.'],
            'pais_destino_codigo' => ['nombre' => 'Destino de exportación', 'detalle' => 'Confirma el país al que se dirigirá el producto.'],
            'campana' => ['nombre' => 'Campaña de exportación', 'detalle' => 'Registra la campaña con la que trabajarás.'],
            'consulta_por_producto_origen_destino' => ['nombre' => 'Consulta oficial de requisitos', 'detalle' => 'Guarda la consulta hecha para producto, origen y destino.'],
            'fecha_consulta' => ['nombre' => 'Fecha de la consulta', 'detalle' => 'Registra cuándo verificaste los requisitos.'],
            'fuente_oficial' => ['nombre' => 'Fuente oficial consultada', 'detalle' => 'Guarda el enlace, captura o documento de la fuente revisada.'],
            'consulta_acir' => ['nombre' => 'Resultado de consulta ACIR de USDA APHIS', 'detalle' => 'Guarda el resultado que corresponde a tu producto, origen y destino.'],
            'consulta_senasa' => ['nombre' => 'Consulta de requisitos en SENASA', 'detalle' => 'Guarda la consulta de exportación realizada en SENASA.'],
            'ficha_producto_exportacion' => ['nombre' => 'Ficha de producto para exportación', 'detalle' => 'Registra producto, variedad, presentación, origen, destino y campaña usados en la consulta.'],
            'confirmacion_exportador' => ['nombre' => 'Confirmación del exportador o importador', 'detalle' => 'Guarda la indicación escrita del responsable comercial, si corresponde.'],
            'solicitud_sns024' => ['nombre' => 'Solicitud SNS-024 registrada', 'detalle' => 'Guarda la solicitud o constancia asociada al trámite.'],
            'croquis_predio' => ['nombre' => 'Croquis de caminos y vías de comunicación', 'detalle' => 'Guarda el croquis usado para la solicitud.'],
            'practicas_fitosanitarias' => ['nombre' => 'Descripción de prácticas fitosanitarias', 'detalle' => 'Guarda la descripción de las prácticas realizadas en el campo.'],
            'comprobante_pago' => ['nombre' => 'Comprobante de pago', 'detalle' => 'Guarda el voucher del trámite, cuando corresponda.'],
            'certificado_lugar_produccion' => ['nombre' => 'Certificado del lugar de producción', 'detalle' => 'Guarda el certificado una vez emitido por SENASA.'],
            'identificacion_lote' => ['nombre' => 'Identificación del lote', 'detalle' => 'Registra el lote, predio de origen y fecha de cosecha.'],
            'registro_traslado' => ['nombre' => 'Registro de traslado', 'detalle' => 'Guarda la guía, constancia o registro del traslado hacia la planta.'],
            'planta_asociada' => ['nombre' => 'Datos de la planta asociada', 'detalle' => 'Conserva los datos de la planta de tratamiento o empaque que recibirá el producto.'],
            'certificado_planta_vigente' => ['nombre' => 'Certificado vigente de la planta', 'detalle' => 'Guarda una copia si la planta debe acreditar su certificación vigente.'],
            'inspeccion_envio' => ['nombre' => 'Registro de inspección del envío', 'detalle' => 'Guárdalo cuando corresponda al envío específico.'],
            'certificado_fitosanitario' => ['nombre' => 'Certificado fitosanitario', 'detalle' => 'Guárdalo cuando sea emitido para el envío.'],
            'exigencia_comprador' => ['nombre' => 'Exigencia escrita del comprador', 'detalle' => 'Guarda el correo, contrato o especificación que solicita este requisito.'],
            'plan_auditoria' => ['nombre' => 'Plan de auditoría', 'detalle' => 'Organiza el plan o cronograma de la auditoría.'],
            'certificado_si_aplica' => ['nombre' => 'Certificado, si aplica', 'detalle' => 'Guárdalo cuando la entidad certificadora lo emita.'],
            'checklist_social' => ['nombre' => 'Checklist de prácticas sociales', 'detalle' => 'Organiza la evidencia solicitada para la evaluación social.'],
            'auditoria' => ['nombre' => 'Evidencia de auditoría', 'detalle' => 'Guarda resultados, agenda o constancias relacionadas con la auditoría.'],
            'autoevaluacion' => ['nombre' => 'Autoevaluación', 'detalle' => 'Guarda la autoevaluación requerida por el programa comercial.'],
            'plan_gestion_ambiental' => ['nombre' => 'Plan de gestión ambiental', 'detalle' => 'Organiza el plan y sus evidencias ambientales.'],
            'especificacion_comprador_vigente' => ['nombre' => 'Especificación vigente del comprador', 'detalle' => 'Guarda la versión vigente de la condición comercial.'],
        ];

        return collect($evidences)
            ->filter(fn (mixed $evidence): bool => is_string($evidence))
            ->values()
            ->map(fn (string $evidence): array => [
                'codigo' => $evidence,
                'nombre' => $documents[$evidence]['nombre'] ?? ucfirst(str_replace('_', ' ', $evidence)),
                'detalle' => $documents[$evidence]['detalle'] ?? 'Guarda una copia si este documento o evidencia corresponde a tu trámite.',
                'nivel' => 'principal',
            ])
            ->all();
    }

    /**
     * Texto de la guía que AgroRuta muestra dentro de cada paso. Solo los
     * elementos con fuente identificada se marcan como publicados; las
     * condiciones de campaña o de destino permanecen explícitamente por
     * confirmar para no convertir una referencia en un requisito inventado.
     *
     * @return array<string, mixed>
     */
    private function instructionFor(string $code): array
    {
        return match ($code) {
            'PREDIO-PERFIL' => ['titulo' => 'Completa los datos de tu predio', 'resumen' => 'Registra cultivo, variedad, presentación, destino y campaña para armar tu ruta de exportación.'],
            'DESTINO-CONSULTA-VIGENTE' => ['titulo' => 'Confirma los requisitos de tu destino', 'resumen' => 'Consulta los requisitos para tu producto, origen y destino antes de tratar un paso como obligatorio.'],
            'US-ACIR-EDWARD' => [
                'titulo' => 'Consulta la admisibilidad en EE. UU.',
                'resumen' => 'AgroRuta centraliza lo que debes verificar para Mango Edward fresco de Perú. Las medidas técnicas finales deben salir del resultado vigente de APHIS y de SENASA para tu campaña.',
                'guia_centralizada' => [
                    'titulo' => 'Qué debes confirmar antes de iniciar el trámite',
                    'responsable' => 'Productor con apoyo del exportador o importador, si participa en la operación.',
                    'items' => [
                        ['titulo' => 'Admisibilidad del producto', 'detalle' => 'Verifica en ACIR que el producto consultado sea mango fresco, con origen Perú y destino Estados Unidos. APHIS señala que las condiciones varían según producto y país de origen.', 'estado' => 'confirmar_campana'],
                        ['titulo' => 'Medidas fitosanitarias aplicables', 'detalle' => 'Anota exactamente las condiciones que muestre la consulta vigente: tratamiento, inspección, certificado u otra medida. No asumas que una condición de otro mercado o campaña aplica a tu envío.', 'estado' => 'confirmar_campana'],
                        ['titulo' => 'Consulta equivalente en Perú', 'detalle' => 'Contrasta el resultado con la consulta de exportación de SENASA para el mismo producto, origen y destino.', 'estado' => 'publicado'],
                        ['titulo' => 'Coordinación comercial', 'detalle' => 'Si exportas mediante una empresa, solicita por escrito qué planta, programa y documentos manejan para tu fruta.', 'estado' => 'organizar'],
                    ],
                    'nota' => 'Esta ficha evita empezar desde cero, pero no reemplaza el resultado de la consulta oficial vigente para la campaña.',
                ],
            ],
            'SNS-024' => [
                'titulo' => 'Prepara la solicitud de tu lugar de producción',
                'resumen' => 'SENASA publica los documentos base de SNS-024. Reúne esta carpeta antes de solicitar la certificación y guarda la respuesta de la inspección.',
                'guia_centralizada' => [
                    'titulo' => 'Requisitos publicados por SENASA para solicitar SNS-024',
                    'responsable' => 'Titular o responsable del lugar de producción.',
                    'items' => [
                        ['titulo' => 'Solicitud de certificación fitosanitaria', 'detalle' => 'Con RUC, se realiza virtualmente por VUCE mediante SNS-024 y se adjuntan los documentos indicados. SENASA también describe una vía presencial.', 'estado' => 'publicado'],
                        ['titulo' => 'Croquis de caminos y vías de comunicación', 'detalle' => 'Prepara el croquis del predio. SENASA lo lista expresamente entre los requisitos del trámite.', 'estado' => 'publicado'],
                        ['titulo' => 'Descripción de prácticas fitosanitarias', 'detalle' => 'Describe las prácticas habituales usadas en el campo para controlar plagas.', 'estado' => 'publicado'],
                        ['titulo' => 'Pago y comprobante', 'detalle' => 'La publicación oficial muestra una tasa por hectárea o fracción; confirma el importe vigente en la fuente antes de pagar y guarda el voucher.', 'estado' => 'confirmar_campana'],
                        ['titulo' => 'Inspección y certificado', 'detalle' => 'SENASA coordina la inspección y, si se aprueba, emite el certificado. Conserva las observaciones, el informe y el certificado resultante.', 'estado' => 'publicado'],
                    ],
                    'nota' => 'Estos son los requisitos documentales publicados para SNS-024. La aplicabilidad de este trámite a Mango Edward fresco con destino EE. UU. se confirma en la consulta vigente de la campaña.',
                ],
            ],
            'COSECHA-PTE' => ['titulo' => 'Organiza la trazabilidad de la cosecha', 'resumen' => 'Identifica el lote, registra el traslado y conserva los datos de la planta que recibirá el producto.', 'precondicion' => 'Antes debes completar la certificación del lugar de producción.'],
            'SNS-029' => ['titulo' => 'Coordina la planta asociada', 'resumen' => 'Confirma si aplica para tu operación y organiza los documentos de la planta de tratamiento o empaque.'],
            'SNS-022' => ['titulo' => 'Prepara la documentación del envío', 'resumen' => 'Este paso corresponde a un envío específico; organiza la información cuando tu exportación esté lista para gestionarse.'],
            'GLOBALGAP-IFA' => ['titulo' => 'Confirma lo que pide tu comprador', 'resumen' => 'Guarda la exigencia comercial y organiza el plan de auditoría si el comprador solicita esta certificación.'],
            'GRASP' => ['titulo' => 'Organiza la evaluación de prácticas sociales', 'resumen' => 'Reúne la evidencia social solo si el comprador o programa comercial la solicita.'],
            'SMETA' => ['titulo' => 'Organiza la auditoría ética', 'resumen' => 'Guarda la exigencia del comprador y prepara la evidencia para la auditoría si corresponde.'],
            'RAINFOREST' => ['titulo' => 'Organiza la evidencia de sostenibilidad', 'resumen' => 'Reúne el plan ambiental y la evidencia solo si el programa o comprador lo exige.'],
            default => ['titulo' => 'Revisa y organiza este paso', 'resumen' => 'Guarda la información relevante y confirma los requisitos con la entidad o comprador correspondiente.'],
        };
    }
}
