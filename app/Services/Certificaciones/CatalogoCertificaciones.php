<?php

namespace App\Services\Certificaciones;

use App\Models\Certificacion;
use InvalidArgumentException;

class CatalogoCertificaciones
{
    /** @return array<int, array<string, mixed>> */
    public function disponibles(): array
    {
        return collect($this->plantillas())
            ->map(fn (array $plantilla, string $codigo): array => [
                'codigo' => $codigo,
                'nombre' => $plantilla['nombre'],
                'resumen' => $plantilla['resumen'],
                'tipo' => $plantilla['tipo'],
            ])
            ->values()
            ->all();
    }

    /** @return array{nombre: string, tipo: string, resumen: string, fuentes: array<int, array<string, string>>, pasos: array<int, array<string, mixed>>} */
    public function obtener(string $codigo): array
    {
        $plantilla = $this->plantillas()[$codigo] ?? null;

        if ($plantilla === null) {
            throw new InvalidArgumentException('La certificación elegida no está disponible.');
        }

        return $plantilla;
    }

    public function crearPasos(Certificacion $certificacion): void
    {
        $plantilla = $this->obtener($certificacion->codigo);

        foreach ($plantilla['pasos'] as $orden => $paso) {
            $certificacion->pasos()->create([
                ...$paso,
                // Cada requisito conserva la fuente oficial de su certificación
                // para que pueda revisarse incluso fuera de la pantalla resumen.
                'fuentes' => $paso['fuentes'] ?: ($plantilla['fuentes']),
                'orden' => $orden + 1,
                'estado' => 'por_organizar',
            ]);
        }
    }

    /** @return array<string, array{nombre: string, tipo: string, resumen: string, fuentes: array<int, array<string, string>>, pasos: array<int, array<string, mixed>>}> */
    private function plantillas(): array
    {
        return [
            'BPA-SENASA' => [
                'nombre' => 'BPA – SENASA',
                'tipo' => 'nacional_voluntaria',
                'resumen' => 'Ruta para organizar la certificación voluntaria de Buenas Prácticas Agrícolas del predio.',
                'fuentes' => [['titulo' => 'Sello de Buenas Prácticas Agrícolas – SENASA', 'url' => 'https://www.gob.pe/institucion/senasa/campa%C3%B1as/129101-sello-de-buenas-practicas-agricolas-bpa-del-senasa']],
                'pasos' => [
                    $this->paso('BPA-SOLICITUD', 'Planifica y reúne los datos del predio', 'Define el predio, cultivo y responsable técnico antes de solicitar la verificación.', ['dni_o_ruc', 'documento_tenencia_predio', 'plano_y_croquis']),
                    $this->paso('BPA-CAPACITACION', 'Acredita la capacitación o asistencia técnica', 'Guarda la constancia de asistencia técnica o de participación en una ECA de BPA.', ['constancia_asistencia_tecnica_o_eca']),
                    $this->paso('BPA-IMPLEMENTACION', 'Implementa las buenas prácticas', 'Organiza registros de agua, insumos, higiene, cosecha, residuos y trazabilidad.', ['permiso_uso_agua_si_aplica', 'registros_de_campo', 'registro_cosecha_y_trazabilidad']),
                    $this->paso('BPA-VERIFICACION', 'Solicita la verificación de SENASA', 'Conserva la solicitud y el acta o las observaciones de la visita.', ['solicitud_bpa', 'acta_de_verificacion']),
                    $this->paso('BPA-CORRECCIONES', 'Atiende las observaciones', 'Si la verificación deja observaciones, guarda el plan de acción y su evidencia.', ['plan_accion_correctiva']),
                    $this->paso('BPA-CERTIFICADO', 'Guarda el sello o certificado BPA', 'Registra su fecha de emisión y vencimiento cuando SENASA lo emita.', ['certificado_o_sello_bpa']),
                ],
            ],
            'ORGANICA-SENASA' => [
                'nombre' => 'Producción Orgánica',
                'tipo' => 'nacional_y_exportacion',
                'resumen' => 'Ruta para certificar producción orgánica mediante una entidad autorizada por SENASA; aplica a productores individuales y grupos.',
                'fuentes' => [
                    ['titulo' => 'Producción Orgánica – SENASA', 'url' => 'https://www.gob.pe/institucion/senasa/campa%C3%B1as/11030-produccion-organica'],
                    ['titulo' => 'Reglamento técnico de producción orgánica', 'url' => 'https://www.senasa.gob.pe/senasa/descargasarchivos/2020/02/DECRETO-SUPREMO-002-2020-MINAGRI.pdf'],
                ],
                'pasos' => [
                    $this->paso('ORG-ALCANCE', 'Elige certificadora y define el alcance', 'Confirma producto, mercado, parcelas y actividad a certificar. Para exportar o vender a nivel nacional, trabaja con un organismo de certificación autorizado por SENASA; el SGP es de alcance regional para mercado interno.', ['alcance_producto_mercado_y_parcelas', 'cotizacion_de_certificadora', 'contrato_o_solicitud_de_certificacion']),
                    $this->paso('ORG-HISTORIAL', 'Documenta parcelas, historial y transición', 'Registra uso previo de cada parcela, cultivos anteriores, periodo de conversión que corresponda y zonas de amortiguamiento frente a riesgos de contaminación.', ['mapa_de_parcelas_y_amortiguamiento', 'historial_de_parcelas', 'plan_de_transicion_si_aplica']),
                    $this->paso('ORG-PLAN', 'Prepara el sistema de producción orgánica', 'Documenta fertilidad del suelo, semillas, manejo de plagas, prevención de contaminación y los insumos permitidos o restringidos que usarás.', ['plan_de_produccion_organica', 'lista_y_fichas_de_insumos', 'plan_de_manejo_de_plagas_y_fertilidad']),
                    $this->paso('ORG-REGISTROS', 'Lleva registros y separa la producción', 'Demuestra trazabilidad por lote desde la siembra hasta la venta; separa producto convencional, limpia equipos y registra cosecha, almacenamiento y transporte.', ['registro_de_campo_e_insumos', 'registro_de_lote_y_cosecha', 'registro_de_almacenamiento_limpieza_y_transporte']),
                    $this->paso('ORG-SIC', 'Implementa control interno si certificas en grupo', 'Solo para asociación o cooperativa: conserva padrón, reglamento, responsables, inspecciones internas y decisiones sobre miembros aptos o suspendidos.', ['padron_de_miembros_si_aplica', 'reglamento_y_procedimiento_sic_si_aplica', 'informes_de_inspeccion_interna_si_aplica']),
                    $this->paso('ORG-INSPECCION', 'Pasa la inspección y corrige hallazgos', 'Entrega información a la certificadora, acompaña la inspección y responde las no conformidades con acciones correctivas y evidencia.', ['informe_de_inspeccion_o_auditoria', 'no_conformidades_si_aplica', 'plan_y_evidencias_de_accion_correctiva']),
                    $this->paso('ORG-CERTIFICADO', 'Guarda certificado, transacciones y uso de sello', 'El certificado lo emite la entidad de certificación; conserva vigencia, alcance y, cuando corresponda, certificados de transacción y autorización de uso del sello.', ['certificado_organico', 'certificados_de_transaccion_si_aplica', 'autorizacion_de_uso_de_sello_si_aplica']),
                ],
            ],
            'GLOBALGAP-IFA' => [
                'nombre' => 'GLOBALG.A.P. IFA',
                'tipo' => 'comercial',
                'resumen' => 'Ruta IFA para frutas y hortalizas orientada a exportación y cadenas comerciales, con evidencia para una auditoría de organismo aprobado.',
                'fuentes' => [
                    ['titulo' => 'IFA para frutas y hortalizas – GLOBALG.A.P.', 'url' => 'https://globalgap.org/what-we-offer/solutions/ifa-fruit-and-vegetables/'],
                    ['titulo' => 'Productores GLOBALG.A.P.', 'url' => 'https://globalgap.org/producers/'],
                ],
                'pasos' => [
                    $this->paso('GG-ALCANCE', 'Define alcance, opción y certificadora', 'Confirma que IFA para frutas y hortalizas cubre tu cultivo; define opción individual o grupal y solicita cotización a un organismo de certificación aprobado.', ['exigencia_del_comprador_si_aplica', 'alcance_de_cultivos_y_predios', 'cotizacion_de_organismo_aprobado']),
                    $this->paso('GG-DOCUMENTOS', 'Descarga requisitos y registra la operación', 'Trabaja con el Reglamento General, Principios y Criterios y checklist vigentes. Conserva el registro y número GGN asignado cuando corresponda.', ['reglamento_y_checklist_vigentes', 'registro_o_numero_ggn', 'autoevaluacion_inicial']),
                    $this->paso('GG-GESTION', 'Organiza gestión de finca y trazabilidad', 'Mantén mapa e historial de parcelas, responsables, evaluación de riesgos y un procedimiento para rastrear y retirar producto si fuese necesario.', ['mapa_e_historial_de_parcelas', 'evaluacion_de_riesgos', 'procedimiento_de_trazabilidad_y_retiro']),
                    $this->paso('GG-INOCUIDAD', 'Registra inocuidad, insumos y cosecha', 'Reúne evidencia de agua, fertilización, fitosanitarios, higiene, manejo poscosecha y trazabilidad de lotes.', ['registro_de_agua_y_analisis_si_aplica', 'registro_de_fertilizacion_y_aplicaciones', 'registro_de_cosecha_y_lotes']),
                    $this->paso('GG-PERSONAS', 'Documenta trabajadores y seguridad', 'Conserva capacitaciones, higiene, salud y seguridad ocupacional, evaluación de riesgos y acciones para el personal.', ['registro_de_capacitaciones', 'evaluacion_de_riesgos_de_seguridad', 'procedimientos_de_higiene_y_seguridad']),
                    $this->paso('GG-GRUPO', 'Prepara el sistema interno si es grupo', 'Solo para asociaciones o cooperativas: consolida padrón de productores, inspecciones internas, gestión de no conformidades y trazabilidad por miembro.', ['padron_de_productores_si_aplica', 'informes_de_inspeccion_interna_si_aplica', 'registro_de_no_conformidades_internas_si_aplica']),
                    $this->paso('GG-AUDITORIA', 'Realiza auditoría y cierra no conformidades', 'Antes de la auditoría externa realiza una autoevaluación. Para certificar, se requiere 100% de Major Must y al menos 95% de Minor Must; el organismo debe verificar las correcciones.', ['checklist_de_autoevaluacion_final', 'plan_de_auditoria', 'reporte_y_acciones_correctivas']),
                    $this->paso('GG-CERTIFICADO', 'Guarda certificado y programa renovación anual', 'Conserva certificado IFA, alcance, vigencia y plan de renovación. La auditoría de continuidad es anual.', ['certificado_ifa', 'alcance_y_vigencia_del_certificado', 'calendario_de_renovacion']),
                ],
            ],
            'FAIRTRADE' => [
                'nombre' => 'Fairtrade',
                'tipo' => 'comercial_social',
                'resumen' => 'Ruta de comercio justo para organizaciones de pequeños productores, plantaciones u otros alcances elegibles, auditada principalmente por FLOCERT.',
                'fuentes' => [
                    ['titulo' => 'Cómo certificarse como productor Fairtrade', 'url' => 'https://www.fairtrade.net/en/for-business/how-to-get-involved/get-certified-as-a-producer.html'],
                    ['titulo' => 'Proceso de certificación FLOCERT', 'url' => 'https://www.flocert.net/how-to-join-fairtrade/'],
                    ['titulo' => 'Criterios de cumplimiento FLOCERT', 'url' => 'https://www.flocert.net/fairtrade-compliance-criteria/'],
                ],
                'pasos' => [
                    $this->paso('FT-ELEGIBILIDAD', 'Confirma país, producto y tipo de organización', 'Verifica que Perú y tu producto estén en el alcance Fairtrade y define si postulas como organización de pequeños productores, plantación o producción por contrato.', ['validacion_de_pais_producto_y_alcance', 'descripcion_de_organizacion_y_productores', 'contacto_inicial_con_flocert']),
                    $this->paso('FT-APLICACION', 'Completa la aplicación FLOCERT', 'Envía la solicitud; si estás dentro de alcance recibirás Application ID y paquete de aplicación. Guarda documentos firmados, comprobante de tasa y constancia de capacitación en línea cuando sea requerida.', ['application_id_y_paquete_flocert', 'formulario_de_aplicacion_firmado', 'comprobante_de_tasa_y_capacitacion_si_aplica']),
                    $this->paso('FT-GOBIERNO', 'Organiza gobernanza democrática y transparente', 'Para pequeños productores: prepara estatuto, admisión de miembros, padrón con datos de finca, asambleas, elecciones, votaciones y administración transparente.', ['personeria_o_estatuto', 'padron_detallado_de_miembros', 'actas_de_asamblea_elecciones_y_votos']),
                    $this->paso('FT-LABORAL', 'Prepara evidencia social y laboral', 'Documenta contratos y jornadas cuando aplique, salud y seguridad, capacitaciones, mecanismo de quejas y representación de trabajadores en plantaciones.', ['contratos_y_registros_laborales_si_aplica', 'registro_de_capacitacion_y_seguridad', 'mecanismo_de_quejas_y_representacion_si_aplica']),
                    $this->paso('FT-AMBIENTE', 'Documenta prácticas ambientales', 'Organiza evidencia de manejo de plagas e insumos, agua, residuos, conservación y medidas ambientales del estándar que correspondan a tu producto.', ['plan_ambiental', 'registros_de_insumos_y_residuos', 'registros_de_agua_y_conservacion_si_aplica']),
                    $this->paso('FT-COMERCIO', 'Asegura trazabilidad, ventas y Prima Fairtrade', 'Mantén trazabilidad de producto, contratos, facturas y volúmenes. Si recibes Prima Fairtrade, conserva decisiones democráticas, presupuesto, uso y rendición de cuentas.', ['procedimiento_y_registro_de_trazabilidad', 'contratos_facturas_y_registro_de_volumenes', 'plan_y_rendicion_de_uso_de_prima_si_aplica']),
                    $this->paso('FT-AUDITORIA', 'Recibe la auditoría FLOCERT y corrige hallazgos', 'La auditoría revisa documentos, instalaciones, campos, condiciones de trabajo y entrevistas. Guarda plan, informe, no conformidades y pruebas de corrección.', ['plan_de_auditoria', 'reporte_de_auditoria', 'acciones_correctivas_y_evidencias']),
                    $this->paso('FT-CERTIFICADO', 'Guarda decisión, permiso y renovación', 'Conserva la decisión de certificación, certificado o Permission to Trade que aplique. Para productores, el ciclo inicial es de tres años y requiere auditorías periódicas.', ['decision_de_certificacion_o_permission_to_trade', 'certificado_fairtrade', 'calendario_de_auditorias_y_renovacion']),
                ],
            ],
            'RAINFOREST-ALLIANCE' => [
                'nombre' => 'Rainforest Alliance',
                'tipo' => 'comercial_sostenibilidad',
                'resumen' => 'Ruta de sostenibilidad para titulares de certificado de finca: plataforma MyRA/RACP, requisitos aplicables, datos geográficos, auditoría y trazabilidad.',
                'fuentes' => [
                    ['titulo' => 'Certificarse como finca – Rainforest Alliance', 'url' => 'https://knowledge.rainforest-alliance.org/docs/es/getting-certified-as-a-farm'],
                    ['titulo' => 'Proceso de certificación y plazos', 'url' => 'https://knowledge.rainforest-alliance.org/docs/es/certification-process-timelines'],
                    ['titulo' => 'Reglas de certificación para fincas', 'url' => 'https://knowledge.rainforest-alliance.org/docs/es/certification-rules-for-farms'],
                ],
                'pasos' => [
                    $this->paso('RA-REGISTRO', 'Crea perfil MyRA y configura la organización', 'Registra organización, administrador, estructura, sitios, predios, cultivos y unidades de finca. Acepta los términos de certificación antes de abrir la solicitud.', ['perfil_myra_y_datos_de_organizacion', 'estructura_organizacional_y_sitios', 'aceptacion_de_terminos_de_certificacion']),
                    $this->paso('RA-ALCANCE', 'Completa alcance y requisitos aplicables', 'En RACP confirma actividades, productos, fincas y actores incluidos. Exporta “Mis requisitos” para trabajar solo los requisitos aplicables a tu alcance.', ['cuestionario_de_alcance', 'exportacion_de_mis_requisitos', 'lista_de_fincas_cultivos_y_unidades']),
                    $this->paso('RA-GEO', 'Carga polígonos y revisa riesgos geográficos', 'Cada finca debe enviar datos geoespaciales en polígono; organiza archivos KML, KMZ, JSON o GeoJSON y conserva el resultado de evaluación de riesgos.', ['poligonos_de_finca', 'registro_de_atributos_de_finca', 'resultado_de_evaluacion_de_riesgo_gis']),
                    $this->paso('RA-GESTION', 'Organiza gestión, riesgos e indicadores', 'Documenta responsables, evaluación de riesgos, plan de mejora, datos de indicadores, capacitación e inspecciones internas si gestionas un grupo.', ['evaluacion_de_riesgos_y_plan_de_mejora', 'datos_de_indicadores', 'registros_de_capacitacion_e_inspeccion']),
                    $this->paso('RA-SOCIAL', 'Implementa requisitos sociales y trabajo digno', 'Guarda políticas y evidencias sobre condiciones de trabajo, salud y seguridad, quejas, no discriminación y prevención de riesgos de derechos humanos.', ['politica_social_y_laboral', 'registro_de_salud_seguridad_y_capacitacion', 'mecanismo_de_quejas_y_seguimiento']),
                    $this->paso('RA-AMBIENTE', 'Implementa agricultura y protección ambiental', 'Organiza manejo integrado de plagas, insumos, agua, suelo, residuos, biodiversidad y medidas frente a deforestación según los requisitos aplicables.', ['plan_ambiental_y_de_biodiversidad', 'registros_de_insumos_agua_y_residuos', 'registros_agricolas_y_manejo_integrado_de_plagas']),
                    $this->paso('RA-TRAZABILIDAD', 'Prepara trazabilidad de producto y volúmenes', 'Mantén lotes, compras, ventas, conversiones y segregación. Reúne la evidencia que la plataforma y el alcance de tu certificado exijan.', ['procedimiento_de_trazabilidad', 'registro_de_volumenes_y_lotes', 'registros_de_compra_venta_y_conversion_si_aplica']),
                    $this->paso('RA-CAF', 'Envía CAF y contrata ente certificador', 'Completa y valida el Certification Application Form, descarga el CAF, solicita cotizaciones y confirma el contrato o handshake con un ente autorizado en RACP.', ['formulario_caf_enviado', 'caf_descargado', 'cotizacion_contrato_y_handshake']),
                    $this->paso('RA-AUDITORIA', 'Recibe auditoría y cierra no conformidades', 'Revisa el plan de auditoría, entrega documentos solicitados y guarda informe, no conformidades, acciones correctivas y confirmación del ente certificador.', ['plan_de_auditoria', 'reporte_de_auditoria', 'acciones_correctivas_y_confirmacion_del_ente']),
                    $this->paso('RA-CERTIFICADO', 'Guarda certificado y gestiona trazabilidad posterior', 'Conserva certificado, licencia o decisión correspondiente y el soporte de trazabilidad durante su vigencia. Revisa el calendario del siguiente ciclo.', ['certificado_rainforest_alliance', 'licencia_o_decision_de_certificacion', 'calendario_de_ciclo_y_renovacion']),
                ],
            ],
        ];
    }

    /**
     * @param  array<int, string>  $documentos
     * @return array{codigo: string, nombre: string, descripcion: string, documentos_esperados: array<int, array{codigo: string, nombre: string}>, fuentes: array<int, array<string, string>>}
     */
    private function paso(string $codigo, string $nombre, string $descripcion, array $documentos): array
    {
        return [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'documentos_esperados' => collect($documentos)->map(fn (string $codigo): array => [
                'codigo' => $codigo,
                'nombre' => str_replace('_', ' ', $codigo),
            ])->all(),
            'fuentes' => [],
        ];
    }
}
