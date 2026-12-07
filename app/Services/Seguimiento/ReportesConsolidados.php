<?php

namespace App\Services\Seguimiento;

use App\Models\DocumentoCertificacion;
use App\Models\DocumentoRequisito;
use App\Models\OrganizacionProductora;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportesConsolidados
{
    public function __construct(private AccesoSeguimiento $acceso) {}

    /** @param array<string, mixed> $captura */
    public function autorizar(User $actor, array $captura): void
    {
        abort_unless($actor->isActive(), 403);
        foreach ($captura['predios'] as $predio) {
            abort_unless($this->acceso->predios($actor)->whereKey($predio['id'])->exists(), 403);
        }
        foreach ($captura['certificaciones'] as $certificacion) {
            abort_unless($this->acceso->certificaciones($actor)->whereKey($certificacion['id'])->exists(), 403);
        }
        foreach ($captura['evidencias'] as $archivo) {
            $documento = $archivo['tipo'] === 'requisito' ? DocumentoRequisito::find((int) $archivo['id']) : DocumentoCertificacion::find((int) $archivo['id']);
            abort_unless($documento && $this->acceso->documento($actor, $documento), 403);
        }
        if (! empty($captura['filtros']['organizacion_id'])) {
            $org = OrganizacionProductora::find((int) $captura['filtros']['organizacion_id']);
            abort_unless($org && ($org->user_id === $actor->id || $actor->rol->value === 'administrador'), 403);
        }
    }

    /** @param array<string, mixed> $captura */
    public function generar(string $id, array $captura): void
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('reportes.consolidado', ['datos' => $captura])->render());
        $pdf->setPaper('A4');
        $pdf->render();
        if (! Storage::disk('local')->put("reportes/{$id}/consolidado.pdf", $pdf->output())) {
            throw new \RuntimeException('No se pudo escribir el reporte PDF.');
        }
        $libro = new Spreadsheet;
        $hojas = [
            'Resumen' => [['Concepto', 'Valor'], ['Generado en', $captura['generado_en']], ['Zona horaria', $captura['zona']], ['Desde', $captura['filtros']['desde'] ?? 'Todos'], ['Hasta', $captura['filtros']['hasta'] ?? 'Todos'], ['Promedio días por etapa', $captura['promedio_dias_etapa']], ['Etapas medidas', $captura['muestra_etapas']], ['Asociados incluidos', $captura['asociados']['total']], ['Asociados preparados', $captura['asociados']['preparados']], ['Nota', $captura['nota']]],
            'Predios' => [['Predio', 'Productor', 'Cultivo', 'Destino', 'Requisitos', 'Completados', 'Avance %'], ...array_map(fn ($r) => [$r['nombre'], $r['productor'], $r['cultivo'], $r['destino'], $r['requisitos'], $r['completados'], $r['avance']], $captura['predios'])],
            'Certificaciones' => [['Certificación', 'Predio ID', 'Estado', 'Pasos', 'Organizados', 'Preparación %', 'Vigencias sin confirmar'], ...array_map(fn ($r) => [$r['nombre'], $r['predio_id'], $r['estado'], $r['pasos'], $r['organizados'], $r['preparacion'], $r['vigencias_sin_confirmar']], $captura['certificaciones'])],
            'Requisitos' => [['Requisito', 'Etapa', 'Certificación', 'Estado', 'Días en estado', 'Inicio', 'Fin', 'Cierre estimado', 'Muestra'], ...array_map(fn ($r) => [$r['nombre'], $r['etapa'], $r['certificacion'], $r['estado'], $r['dias_en_estado'], $r['inicio'], $r['fin'], $r['estimacion'], $r['muestra']], $captura['requisitos'])],
            'Evidencias' => [['Nombre', 'Paso', 'Certificación', 'Fecha documento', 'Vence', 'Vigencia', 'Bytes'], ...array_map(fn ($r) => [$r['nombre'], $r['paso'], $r['certificacion'], $r['fecha'], $r['vence'], $r['vigencia'], $r['bytes']], $captura['evidencias'])],
            'Alertas' => [['Elemento', 'Tipo', 'Nivel', 'Fecha'], ...array_map(fn ($r) => [$r['nombre'], $r['tipo'], $r['nivel'], $r['fecha']], $captura['alertas'])],
            'Actividad' => [['Requisito ID', 'Paso ID', 'Anterior', 'Estado', 'Fecha', 'Histórico desconocido'], ...array_map(fn ($r) => [$r['requisito_id'], $r['paso_id'], $r['anterior'], $r['estado'], $r['fecha'], $r['historico_desconocido'] ? 'Sí' : 'No'], $captura['actividad'])],
        ];
        foreach ($hojas as $nombre => $filas) {
            $hoja = $libro->createSheet()->setTitle($nombre);
            foreach ($filas as $i => $fila) {
                foreach ($fila as $j => $valor) {
                    // Los textos se escriben explícitamente como cadenas, incluso si empiezan por =, + o @.
                    $tipo = is_int($valor) || is_float($valor) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING;
                    $celda = $hoja->getCell([$j + 1, $i + 1]);
                    $celda->setValueExplicit($valor ?? '', $tipo);
                    if (is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
                        $celda->setValueExplicit(Date::PHPToExcel(new \DateTimeImmutable($valor)), DataType::TYPE_NUMERIC);
                        $celda->getStyle()->getNumberFormat()->setFormatCode('yyyy-mm-dd');
                    }
                }
            }
            $hoja->freezePane('A2');
            $hoja->setAutoFilter($hoja->calculateWorksheetDimension());
            $hoja->getStyle('1:1')->getFont()->setBold(true);
            for ($columna = 1; $columna <= count($filas[0]); $columna++) {
                $hoja->getColumnDimensionByColumn($columna)->setWidth(26);
            }
        }
        $libro->removeSheetByIndex(0);
        $libro->setActiveSheetIndex(0);
        $temporal = tempnam(sys_get_temp_dir(), 'agroruta-xlsx-');
        try {
            (new Xlsx($libro))->save($temporal);
            $contenido = file_get_contents($temporal);
            if ($contenido === false || ! Storage::disk('local')->put("reportes/{$id}/consolidado.xlsx", $contenido)) {
                throw new \RuntimeException('No se pudo escribir el reporte Excel.');
            }
        } finally {
            unlink($temporal);
            $libro->disconnectWorksheets();
        }
    }
}
