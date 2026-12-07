<!doctype html>
<html lang="es"><head><meta charset="utf-8"><style>
@page { margin: 20mm 16mm; } body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #172b24; } h1 { font-size: 20px; } h2 { font-size: 13px; margin-top: 22px; page-break-after: avoid; } table { width:100%; border-collapse:collapse; table-layout:fixed; } th,td { border:1px solid #ccd6cf; padding:4px; overflow-wrap:break-word; } th { background:#edf5f0; text-align:left; } thead { display:table-header-group; } tr { page-break-inside:avoid; } .nota { color:#46564c; line-height:1.6; }
</style></head><body>
<h1>Reporte de preparación de AgroRuta</h1>
<p>Generado: {{ \Carbon\CarbonImmutable::parse($datos['generado_en'])->setTimezone($datos['zona'])->format('d/m/Y H:i:s') }} · Zona operativa: {{ $datos['zona'] }}</p>
<p>Actividad desde {{ $datos['filtros']['desde'] ?? 'el inicio' }} hasta {{ $datos['filtros']['hasta'] ?? 'hoy' }}. Certificación: {{ $datos['filtros']['certificacion'] ?? 'todas' }}.</p>
<p class="nota">{{ $datos['nota'] }}</p>
<p>Promedio de días por etapa: {{ $datos['promedio_dias_etapa'] ?? 'Sin historial suficiente' }} · Etapas medidas: {{ $datos['muestra_etapas'] }}.</p>
<p>Asociados preparados: {{ $datos['asociados']['preparados'] }} de {{ $datos['asociados']['total'] }} ({{ $datos['asociados']['porcentaje'] ?? 'Sin datos' }} %).</p>
<h2>Predios incluidos</h2><table><thead><tr><th>Predio y productor</th><th>Cultivo y destino</th><th>Avance de ruta</th></tr></thead><tbody>
@forelse($datos['predios'] as $p)<tr><td>{{ $p['nombre'] }}<br>{{ $p['productor'] }}</td><td>{{ $p['cultivo'] }} · {{ $p['destino'] }}</td><td>{{ $p['avance'] === null ? 'Sin datos' : $p['avance'].' %' }}<br>{{ $p['cobertura'] ? 'Ruta priorizada' : 'Cobertura parcial' }}</td></tr>@empty<tr><td colspan="3">No hay predios para los filtros seleccionados.</td></tr>@endforelse
</tbody></table>
<h2>Certificaciones</h2><table><thead><tr><th>Certificación</th><th>Preparación documental</th><th>Vigencia por confirmar</th></tr></thead><tbody>
@foreach($datos['certificaciones'] as $c)<tr><td>{{ $c['nombre'] }} · {{ str_replace('_', ' ', $c['estado']) }}</td><td>{{ $c['preparacion'] ?? 'Sin datos' }} % ({{ $c['organizados'] }}/{{ $c['pasos'] }})</td><td>{{ $c['vigencias_sin_confirmar'] }} archivos sin fecha</td></tr>@endforeach
</tbody></table>
<h2>Requisitos y bloqueos</h2><table><thead><tr><th>Requisito</th><th>Estado</th><th>Dependencias pendientes</th><th>Días en estado</th></tr></thead><tbody>
@foreach($datos['requisitos'] as $r)<tr><td>{{ $r['nombre'] }}</td><td>{{ str_replace('_', ' ', $r['estado']) }}</td><td>{{ implode(', ', $r['pendientes']) ?: 'Ninguna' }}</td><td>{{ $r['dias_en_estado'] ?? 'Sin historial' }}</td></tr>@endforeach
</tbody></table>
<div style="page-break-inside:avoid"><h2>Alertas</h2><table><thead><tr><th>Elemento</th><th>Situación</th><th>Fecha</th></tr></thead><tbody>
@forelse($datos['alertas'] as $a)<tr><td>{{ $a['nombre'] }}</td><td>{{ str_replace('_', ' ', $a['nivel']) }}</td><td>{{ $a['fecha'] }}</td></tr>@empty<tr><td colspan="3">Sin alertas detectadas.</td></tr>@endforelse
</tbody></table>
</div><h2>Índice de evidencias autorizadas del período</h2><table><thead><tr><th>Nombre</th><th>Paso</th><th>Fecha y vencimiento</th><th>Vigencia</th></tr></thead><tbody>
@forelse($datos['evidencias'] as $a)<tr><td>{{ $a['nombre'] }}</td><td>{{ $a['paso'] }}</td><td>{{ $a['fecha'] ?? 'Sin fecha' }} / {{ $a['vence'] ?? 'Sin fecha' }}</td><td>{{ str_replace('_', ' ', $a['vigencia']) }}</td></tr>@empty<tr><td colspan="4">No hay evidencias autorizadas en el período.</td></tr>@endforelse
</tbody></table><p class="nota">Los documentos originales permanecen privados en AgroRuta. Este reporte organiza metadatos y no sustituye certificados ni dictámenes oficiales.</p>
</body></html>
