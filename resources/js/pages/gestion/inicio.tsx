import { Link, usePage } from '@inertiajs/react';
import {
    Workspace,
    Section,
    Estado,
    caseUrl,
    casesUrl,
    buttonClass,
} from '@/components/gestion';
import type { CasoResumen, EstadoCaso, Rol, ResumenSla } from '@/types/soporte';

const etiquetas: Record<EstadoCaso, string> = {
    abierto: 'Abiertos',
    en_atencion: 'En atención',
    esperando_agricultor: 'Esperando respuesta',
    resuelto: 'Con solución propuesta',
    cerrado: 'Cerrados',
};

const colores: Record<EstadoCaso, string> = {
    abierto: 'bg-sky-500',
    en_atencion: 'bg-amber-500',
    esperando_agricultor: 'bg-violet-500',
    resuelto: 'bg-emerald-500',
    cerrado: 'bg-slate-400',
};

export default function Inicio({
    sla,
    totales,
    usuarios,
    alertas,
    tendencia,
    carga_asesores,
    embudo_documental,
    recientes,
    mensajes_nuevos,
}: {
    sla: ResumenSla;
    totales: Partial<Record<EstadoCaso, number>>;
    usuarios: {
        agricultores: number;
        asesores: number;
        administradores: number;
        fuentes: number;
        fuentes_vigentes: number;
        fuentes_sin_reglas: number;
    } | null;
    alertas: {
        sin_asignar: number;
        sin_leer: number;
        sin_actividad: {
            id: number;
            codigo: string;
            asunto: string;
            fecha: string;
        } | null;
    } | null;
    tendencia: { semana: string; creadas: number; resueltas: number }[];
    carga_asesores: {
        id: number;
        nombre: string;
        casos_abiertos: number;
        casos_sin_movimiento: number;
        espera_promedio_horas: number;
    }[];
    embudo_documental: {
        pasos_totales: number;
        tipos_requeridos: number;
        documentos_organizados: number;
        documentos_pendientes: number;
        pasos_sin_archivos: number;
        pasos_en_proceso: number;
        pasos_organizados: number;
    } | null;
    recientes: CasoResumen[];
    mensajes_nuevos: number;
}) {
    const rol = usePage().props.auth.user.rol as Rol;
    const estados: EstadoCaso[] = [
        'abierto',
        'en_atencion',
        'esperando_agricultor',
        'resuelto',
    ];
    const totalCasos = estados.reduce(
        (total, estado) => total + (totales[estado] ?? 0),
        0,
    );
    return (
        <Workspace
            title={rol === 'administrador' ? 'Administración' : 'Mi atención'}
            description={
                rol === 'administrador'
                    ? 'Gestiona el equipo, distribuye solicitudes y mantiene las rutas disponibles.'
                    : 'Atiende tus casos asignados y orienta al agricultor.'
            }
            actions={
                <Link className={buttonClass} href={casesUrl(rol)}>
                    Ver solicitudes
                </Link>
            }
        >
            <Section title={`Objetivos de atención · últimos ${sla.dias} días`}>
                <div className="grid gap-4 sm:grid-cols-2">
                    {(['respuesta', 'resolucion'] as const).map((fase) => <div key={fase} className="rounded-lg border p-4">
                        <h3 className="font-semibold">{fase === 'respuesta' ? 'Primera respuesta' : 'Primera solución'}</h3>
                        <p>{sla[fase].en_plazo} en plazo · <strong className="text-red-700">{sla[fase].vencido} vencidos</strong> · {sla[fase].pendiente} pendientes</p>
                        <p className="text-sm text-slate-600">{sla[fase].sin_medicion} sin política histórica · {sla[fase].cancelado} cancelados</p>
                    </div>)}
                </div>
                <p className="mt-2 text-xs text-slate-600">Objetivos configurables del piloto en tiempo corrido. Cada solicitud conserva la política vigente al abrirse.</p>
            </Section>
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {estados.map((estado) => (
                    <Link
                        key={estado}
                        href={
                            casesUrl(rol) + '?asignacion=todas&estado=' + estado
                        }
                        className="rounded-xl border border-slate-200 bg-white p-5"
                    >
                        <Estado estado={estado} />
                        <p className="mt-3 text-3xl font-bold">
                            {totales[estado] ?? 0}
                        </p>
                    </Link>
                ))}
            </div>
            {alertas && (
                <Section title="Atención prioritaria">
                    <div className="grid gap-3 lg:grid-cols-3">
                        <PriorityCard
                            label="Solicitudes sin asesor"
                            value={alertas.sin_asignar}
                            detail={
                                alertas.sin_asignar > 0
                                    ? 'Asigna un responsable para iniciar la atención.'
                                    : 'Todas las solicitudes abiertas tienen responsable.'
                            }
                            href={
                                casesUrl(rol) + '?asignacion=sin_asignar'
                            }
                            tone="amber"
                        />
                        <PriorityCard
                            label="Mensajes por revisar"
                            value={alertas.sin_leer}
                            detail={
                                alertas.sin_leer > 0
                                    ? 'Hay respuestas nuevas que requieren lectura.'
                                    : 'No hay mensajes nuevos pendientes.'
                            }
                            href={
                                casesUrl(rol) +
                                '?sin_leer=1&asignacion=todas'
                            }
                            tone="sky"
                        />
                        {alertas.sin_actividad ? (
                            <PriorityCard
                                label="Caso con más espera"
                                value={alertas.sin_actividad.codigo}
                                detail={alertas.sin_actividad.asunto}
                                href={caseUrl(alertas.sin_actividad.id, rol)}
                                tone="violet"
                            />
                        ) : (
                            <PriorityCard
                                label="Caso con más espera"
                                value="Al día"
                                detail="No hay solicitudes abiertas sin seguimiento."
                                href={casesUrl(rol) + '?asignacion=todas'}
                                tone="emerald"
                            />
                        )}
                    </div>
                </Section>
            )}
            {usuarios && (
                <Section title="Panorama operativo">
                    <div className="grid gap-6 xl:grid-cols-2">
                        <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div className="flex items-baseline justify-between gap-3">
                                <div>
                                    <h3 className="font-bold text-slate-900">
                                        Distribución de solicitudes
                                    </h3>
                                    <p className="mt-1 text-sm text-slate-600">
                                        {totalCasos} casos en seguimiento
                                    </p>
                                </div>
                                <Link
                                    href={casesUrl(rol) + '?asignacion=todas'}
                                    className="text-sm font-semibold text-emerald-800 hover:underline"
                                >
                                    Ver detalle
                                </Link>
                            </div>
                            <div
                                className="mt-4 flex h-3 overflow-hidden rounded-full bg-slate-200"
                                aria-label={`Distribución de ${totalCasos} solicitudes`}
                            >
                                {estados.map((estado) => {
                                    const cantidad = totales[estado] ?? 0;

                                    return cantidad > 0 ? (
                                        <div
                                            key={estado}
                                            className={colores[estado]}
                                            style={{
                                                width: `${(cantidad / totalCasos) * 100}%`,
                                            }}
                                            title={`${etiquetas[estado]}: ${cantidad}`}
                                        />
                                    ) : null;
                                })}
                            </div>
                            <div className="mt-4 grid gap-2 sm:grid-cols-2">
                                {estados.map((estado) => (
                                    <Link
                                        key={estado}
                                        href={
                                            casesUrl(rol) +
                                            '?asignacion=todas&estado=' +
                                            estado
                                        }
                                        className="flex items-center justify-between rounded-lg px-2 py-1.5 text-sm hover:bg-white"
                                    >
                                        <span className="flex items-center gap-2 text-slate-700">
                                            <span
                                                aria-hidden="true"
                                                className={`h-2.5 w-2.5 rounded-full ${colores[estado]}`}
                                            />
                                            {etiquetas[estado]}
                                        </span>
                                        <strong className="text-slate-900">
                                            {totales[estado] ?? 0}
                                        </strong>
                                    </Link>
                                ))}
                            </div>
                        </div>

                        <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <h3 className="font-bold text-slate-900">
                                Equipo y salud del catálogo
                            </h3>
                            <p className="mt-1 text-sm text-slate-600">
                                Indicadores para priorizar la administración.
                            </p>
                            <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <MetricCard
                                    label="Agricultores activos"
                                    value={usuarios.agricultores}
                                    tone="emerald"
                                />
                                <MetricCard
                                    label="Asesores activos"
                                    value={usuarios.asesores}
                                    tone="sky"
                                />
                                <MetricCard
                                    label="Administradores"
                                    value={usuarios.administradores}
                                    tone="slate"
                                />
                                <MetricCard
                                    label="Fuentes vigentes"
                                    value={usuarios.fuentes_vigentes}
                                    tone="emerald"
                                />
                                <MetricCard
                                    label="Por revisar"
                                    value={usuarios.fuentes}
                                    tone="amber"
                                />
                                <MetricCard
                                    label="Sin reglas vinculadas"
                                    value={usuarios.fuentes_sin_reglas}
                                    tone="violet"
                                />
                            </div>
                            <p className="mt-4 text-xs leading-5 text-slate-600">
                                Revisa las fuentes pendientes y las que no tienen reglas
                                vinculadas antes de publicarlas en las rutas.
                            </p>
                        </div>
                    </div>
                </Section>
            )}
            {usuarios && (
                <Section title="Carga del equipo y expediente">
                    <div className="grid gap-6 xl:grid-cols-2">
                        <AdvisorLoadChart asesores={carga_asesores} rol={rol} />
                        {embudo_documental && (
                            <DocumentFunnel embudo={embudo_documental} />
                        )}
                    </div>
                </Section>
            )}
            {usuarios && (
                <Section title="Tendencia de atención">
                    <div className="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p className="text-sm text-slate-600">
                                Comparativo de las últimas seis semanas.
                            </p>
                            <div className="mt-2 flex flex-wrap gap-4 text-sm font-semibold text-slate-700">
                                <span className="flex items-center gap-2">
                                    <span className="h-2.5 w-2.5 rounded-sm bg-sky-500" />
                                    Solicitudes creadas
                                </span>
                                <span className="flex items-center gap-2">
                                    <span className="h-2.5 w-2.5 rounded-sm bg-emerald-500" />
                                    Soluciones propuestas
                                </span>
                            </div>
                        </div>
                        <Link
                            href={casesUrl(rol) + '?asignacion=todas'}
                            className="text-sm font-semibold text-emerald-800 hover:underline"
                        >
                            Explorar solicitudes
                        </Link>
                    </div>
                    <WeeklyTrendChart tendencia={tendencia} />
                </Section>
            )}
            <Section title="Respuestas por leer">
                <Link
                    className={buttonClass}
                    href={casesUrl(rol) + '?sin_leer=1&asignacion=todas'}
                >
                    {mensajes_nuevos} casos con mensaje nuevo
                </Link>
            </Section>
            <Section title="Actividad reciente">
                {recientes.length === 0 ? (
                    <p>No tienes solicitudes disponibles todavía.</p>
                ) : (
                    <div className="divide-y divide-slate-100">
                        {recientes.map((caso) => (
                            <Link
                                key={caso.id}
                                className="flex flex-wrap items-center justify-between gap-3 py-4"
                                href={caseUrl(caso.id, rol)}
                            >
                                <div>
                                    <p className="font-bold">
                                        {caso.asunto}{' '}
                                        {caso.sin_leer && (
                                            <span className="text-sm text-amber-800">
                                                Mensaje nuevo
                                            </span>
                                        )}
                                    </p>
                                    <p className="text-sm text-slate-600">
                                        {caso.codigo} · {caso.agricultor}
                                    </p>
                                </div>
                                <Estado estado={caso.estado} />
                            </Link>
                        ))}
                    </div>
                )}
            </Section>
        </Workspace>
    );
}

function AdvisorLoadChart({
    asesores,
    rol,
}: {
    asesores: {
        id: number;
        nombre: string;
        casos_abiertos: number;
        casos_sin_movimiento: number;
        espera_promedio_horas: number;
    }[];
    rol: Rol;
}) {
    const maximo = Math.max(1, ...asesores.map(({ casos_abiertos }) => casos_abiertos));

    return (
        <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <div>
                    <h3 className="font-bold text-slate-900">Carga por asesor</h3>
                    <p className="mt-1 text-sm text-slate-600">
                        Casos abiertos y seguimiento sin movimiento por más de 3 días.
                    </p>
                </div>
                <Link
                    href={casesUrl(rol) + '?asignacion=asignados'}
                    className="text-sm font-semibold text-emerald-800 hover:underline"
                >
                    Ver casos asignados
                </Link>
            </div>
            {asesores.length === 0 ? (
                <p className="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-600">
                    Aún no hay asesores activos para distribuir solicitudes.
                </p>
            ) : (
                <div className="mt-5 space-y-4">
                    {asesores.map((asesor) => (
                        <Link
                            key={asesor.id}
                            href={
                                casesUrl(rol) +
                                '?asignacion=asignados&asesor_id=' +
                                asesor.id
                            }
                            className="block rounded-lg bg-white p-3 transition-colors hover:bg-emerald-50"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <p className="min-w-0 truncate font-semibold text-slate-900">
                                    {asesor.nombre}
                                </p>
                                <span className="shrink-0 text-sm font-bold tabular-nums text-slate-900">
                                    {asesor.casos_abiertos} abiertos
                                </span>
                            </div>
                            <div className="mt-2 h-2 overflow-hidden rounded-full bg-slate-200">
                                <div
                                    className="h-full rounded-full bg-sky-500"
                                    style={{
                                        width: `${(asesor.casos_abiertos / maximo) * 100}%`,
                                    }}
                                />
                            </div>
                            <div className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                                <span>
                                    {asesor.casos_sin_movimiento} sin movimiento ≥ 3 días
                                </span>
                                <span>
                                    Prom. sin movimiento: {formatoHoras(asesor.espera_promedio_horas)}
                                </span>
                            </div>
                        </Link>
                    ))}
                </div>
            )}
        </div>
    );
}

function DocumentFunnel({
    embudo,
}: {
    embudo: {
        pasos_totales: number;
        tipos_requeridos: number;
        documentos_organizados: number;
        documentos_pendientes: number;
        pasos_sin_archivos: number;
        pasos_en_proceso: number;
        pasos_organizados: number;
    };
}) {
    const etapas = [
        {
            label: 'Tipos requeridos',
            value: embudo.tipos_requeridos,
            detail: `${embudo.pasos_totales} pasos visibles`,
            tone: 'bg-slate-700',
        },
        {
            label: 'Por organizar',
            value: embudo.documentos_pendientes,
            detail: `${embudo.pasos_sin_archivos} sin archivos`,
            tone: 'bg-amber-500',
        },
        {
            label: 'En proceso',
            value: embudo.pasos_en_proceso,
            detail: 'pasos con lista incompleta',
            tone: 'bg-sky-500',
        },
        {
            label: 'Organizados',
            value: embudo.pasos_organizados,
            detail: `${embudo.documentos_organizados} tipos vinculados`,
            tone: 'bg-emerald-500',
        },
    ];
    const maximo = Math.max(1, ...etapas.map(({ value }) => value));

    return (
        <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <h3 className="font-bold text-slate-900">Embudo documental</h3>
            <p className="mt-1 text-sm text-slate-600">
                Organización de archivos en los expedientes visibles. No representa aprobación de una entidad externa.
            </p>
            <div className="mt-5 space-y-3">
                {etapas.map((etapa) => (
                    <div key={etapa.label}>
                        <div className="flex items-baseline justify-between gap-3 text-sm">
                            <span className="font-semibold text-slate-800">{etapa.label}</span>
                            <span className="font-bold tabular-nums text-slate-950">{etapa.value}</span>
                        </div>
                        <div className="mt-1.5 h-7 rounded-md bg-white p-1">
                            <div
                                className={`h-full rounded ${etapa.tone}`}
                                style={{ width: `${Math.max(etapa.value > 0 ? 8 : 0, (etapa.value / maximo) * 100)}%` }}
                            />
                        </div>
                        <p className="mt-1 text-xs text-slate-600">{etapa.detail}</p>
                    </div>
                ))}
            </div>
        </div>
    );
}

function formatoHoras(horas: number): string {
    if (horas < 24) {
        return `${horas} h`;
    }

    return `${Math.round((horas / 24) * 10) / 10} d`;
}

function MetricCard({
    label,
    value,
    tone,
}: {
    label: string;
    value: number;
    tone: 'emerald' | 'sky' | 'slate' | 'amber' | 'violet';
}) {
    const tones = {
        emerald: 'border-emerald-100 bg-emerald-50 text-emerald-900',
        sky: 'border-sky-100 bg-sky-50 text-sky-900',
        slate: 'border-slate-200 bg-white text-slate-900',
        amber: 'border-amber-100 bg-amber-50 text-amber-900',
        violet: 'border-violet-100 bg-violet-50 text-violet-900',
    };

    return (
        <div className={`rounded-lg border p-3 ${tones[tone]}`}>
            <p className="text-2xl font-bold tabular-nums">{value}</p>
            <p className="mt-1 text-xs font-semibold leading-4">{label}</p>
        </div>
    );
}

function PriorityCard({
    label,
    value,
    detail,
    href,
    tone,
}: {
    label: string;
    value: string | number;
    detail: string;
    href: string;
    tone: 'amber' | 'sky' | 'violet' | 'emerald';
}) {
    const tones = {
        amber: 'border-amber-200 bg-amber-50 hover:border-amber-300',
        sky: 'border-sky-200 bg-sky-50 hover:border-sky-300',
        violet: 'border-violet-200 bg-violet-50 hover:border-violet-300',
        emerald: 'border-emerald-200 bg-emerald-50 hover:border-emerald-300',
    };

    return (
        <Link
            href={href}
            className={`rounded-xl border p-4 transition-colors ${tones[tone]}`}
        >
            <p className="text-sm font-semibold text-slate-700">{label}</p>
            <p className="mt-2 text-2xl font-bold text-slate-950">{value}</p>
            <p className="mt-2 text-sm leading-5 text-slate-600">{detail}</p>
        </Link>
    );
}

function WeeklyTrendChart({
    tendencia,
}: {
    tendencia: { semana: string; creadas: number; resueltas: number }[];
}) {
    const maximo = Math.max(
        1,
        ...tendencia.flatMap(({ creadas, resueltas }) => [creadas, resueltas]),
    );

    return (
        <div className="mt-5 grid grid-cols-3 gap-3 sm:grid-cols-6">
            {tendencia.map(({ semana, creadas, resueltas }) => (
                <div key={semana} className="min-w-0">
                    <div
                        className="flex h-36 items-end justify-center gap-1.5 rounded-lg bg-slate-50 px-2 pt-3"
                        aria-label={`Semana del ${semana}: ${creadas} creadas y ${resueltas} con solución propuesta`}
                    >
                        <div className="flex h-full w-5 items-end">
                            <div
                                className="w-full rounded-t-sm bg-sky-500"
                                style={{
                                    height:
                                        creadas === 0
                                            ? '0%'
                                            : `${Math.max(8, (creadas / maximo) * 100)}%`,
                                }}
                                title={`${creadas} solicitudes creadas`}
                            />
                        </div>
                        <div className="flex h-full w-5 items-end">
                            <div
                                className="w-full rounded-t-sm bg-emerald-500"
                                style={{
                                    height:
                                        resueltas === 0
                                            ? '0%'
                                            : `${Math.max(8, (resueltas / maximo) * 100)}%`,
                                }}
                                title={`${resueltas} soluciones propuestas`}
                            />
                        </div>
                    </div>
                    <p className="mt-2 text-center text-xs font-semibold text-slate-600">
                        {semana}
                    </p>
                    <p className="text-center text-xs text-slate-500">
                        {creadas} / {resueltas}
                    </p>
                </div>
            ))}
        </div>
    );
}
