import ResumenAvances from '@/components/resumen-avances';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import {
    ArrowRight,
    CalendarDays,
    Check,
    CheckCircle2,
    ChevronDown,
    CircleAlert,
    CircleHelp,
    Clock,
    FileCheck,
    FileText,
    FolderArchive,
    LockKeyhole,
    MapPin,
    ShieldCheck,
    Sprout,
    WalletCards,
} from 'lucide-react';
import { create as solicitarAyuda } from '@/routes/ayuda/solicitudes';

interface Requisito {
    id: number;
    codigo_tramite: string;
    nombre: string;
    categoria: 'legal' | 'destino' | 'comercial';
    estado: 'completado' | 'en_revision' | 'en_proceso' | 'bloqueado';
    dependencia_codigo: string | null;
    fecha_limite: string | null;
    costo_calculado: number | string;
    documento_adjunto: string | null;
    organizacion_documental?: {
        estado: 'sin_archivos' | 'en_proceso' | 'documentos_guardados';
        etiqueta: string;
        total_documentos: number;
        documentos_relacionados: number;
        total_lista: number;
        mensaje: string;
    } | null;
    origen_regla?: {
        ruta?: {
            etapa_codigo?: string | null;
            etapa_nombre?: string | null;
            etapa_descripcion?: string | null;
            orden_etapa?: number | null;
            orden_paso?: number | null;
        } | null;
        explicacion?: string;
        evidencias_esperadas?: string[];
        costo?: { tipo?: 'estimado' | 'confirmado' | 'no_disponible' };
        advertencias?: string[];
        fuente?: {
            autoridad: string;
            titulo: string;
            url?: string | null;
        } | null;
    } | null;
}

interface Predio {
    id: number;
    nombre_unidad: string;
    cultivo: string;
    variedad: string;
    hectareas: number | string;
    departamento: string;
    distrito: string;
    mercado_destino: string;
}

interface Props {
    cobertura_mvp?: boolean;
    predio: Predio | null;
    requisitos: Requisito[];
    progreso: number;
    alerta_bloqueo_hu04?: boolean;
}

type Filter = 'todos' | 'pendientes' | 'completados';

interface EtapaRuta {
    codigo: string;
    nombre: string;
    descripcion: string;
    orden: number;
}

const statusMeta: Record<
    Requisito['estado'],
    { label: string; className: string; icon: typeof CheckCircle2 }
> = {
    completado: {
        label: 'Completado',
        className: 'bg-emerald-50 text-emerald-800 border border-emerald-300',
        icon: CheckCircle2,
    },
    en_revision: {
        label: 'En revisión',
        className: 'bg-amber-50 text-amber-900 border border-amber-300',
        icon: Clock,
    },
    en_proceso: {
        label: 'Por hacer',
        className: 'bg-blue-50 text-blue-900 border border-blue-300',
        icon: FileText,
    },
    bloqueado: {
        label: 'Bloqueado',
        className: 'bg-red-50 text-red-900 border border-red-300',
        icon: LockKeyhole,
    },
};

const documentOrganizationMeta = {
    sin_archivos: 'bg-slate-100 text-slate-700 border border-slate-300',
    en_proceso: 'bg-amber-50 text-amber-900 border border-amber-300',
    documentos_guardados:
        'bg-emerald-50 text-emerald-800 border border-emerald-300',
};

const evidenceLabels: Record<string, string> = {
    solicitud_vuce: 'Solicitud registrada',
    codigo_lugar_produccion: 'Código de lugar de producción',
    constancia_o_pago: 'Constancia o pago',
    consulta_por_producto_origen_destino: 'Consulta oficial de requisitos',
    fecha_consulta: 'Fecha de consulta',
    fuente_oficial: 'Fuente oficial consultada',
    exigencia_comprador: 'Exigencia del comprador',
    plan_auditoria: 'Plan de auditoría',
    certificado_si_aplica: 'Certificado, si corresponde',
    identificacion_lote: 'Identificación del lote',
    registro_traslado: 'Registro de traslado',
    planta_asociada: 'Planta asociada',
};

function formatDate(value: string | null): string | null {
    if (!value) {
        return null;
    }

    const date = new Date(`${value.slice(0, 10)}T12:00:00`);
    return Number.isNaN(date.getTime())
        ? null
        : new Intl.DateTimeFormat('es-PE', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
          }).format(date);
}

function readableEvidence(value: string): string {
    return evidenceLabels[value] ?? value.replaceAll('_', ' ');
}

function etapaDe(requisito: Requisito): EtapaRuta {
    const etapa = requisito.origen_regla?.ruta;

    if (etapa?.etapa_codigo && etapa.etapa_nombre) {
        return {
            codigo: etapa.etapa_codigo,
            nombre: etapa.etapa_nombre,
            descripcion:
                etapa.etapa_descripcion ??
                'Revisa estos pasos antes de continuar tu preparación para exportar.',
            orden: etapa.orden_etapa ?? 99,
        };
    }

    if (
        requisito.codigo_tramite === 'PREDIO-PERFIL' ||
        requisito.codigo_tramite === 'DESTINO-CONSULTA-VIGENTE'
    ) {
        return {
            codigo: 'PREPARAR_PREDIO',
            nombre: '1. Prepara tu predio',
            descripcion:
                'Completa los datos de producción antes de iniciar cualquier trámite.',
            orden: 1,
        };
    }

    if (requisito.codigo_tramite === 'SNS-022') {
        return {
            codigo: 'PREPARAR_ENVIO',
            nombre: '4. Prepara el envío',
            descripcion:
                'Revisa lo que corresponde al envío específico antes de exportar.',
            orden: 4,
        };
    }

    if (requisito.codigo_tramite.startsWith('SNS-')) {
        return {
            codigo: 'REQUISITOS_FITOSANITARIOS',
            nombre: '2. Cumple los requisitos fitosanitarios',
            descripcion:
                'Prepara la información que corresponde a la entidad oficial.',
            orden: 2,
        };
    }

    if (requisito.codigo_tramite === 'COSECHA-PTE') {
        return {
            codigo: 'COSECHA_Y_EMPAQUE',
            nombre: '3. Prepara cosecha y empaque',
            descripcion:
                'Organiza la trazabilidad del lote y la coordinación con la planta.',
            orden: 3,
        };
    }

    if (requisito.categoria === 'comercial') {
        return {
            codigo: 'REQUISITOS_COMPRADOR',
            nombre: '5. Cumple lo que pide tu comprador',
            descripcion:
                'Estos requisitos comerciales solo aplican cuando el comprador o contrato los solicita.',
            orden: 5,
        };
    }

    return {
        codigo: 'OTROS_REQUISITOS',
        nombre: 'Otros requisitos',
        descripcion:
            'Revisa estos pasos antes de continuar tu preparación para exportar.',
        orden: 99,
    };
}

function ordenPasoDe(requisito: Requisito): number {
    if (requisito.origen_regla?.ruta?.orden_paso) {
        return requisito.origen_regla.ruta.orden_paso;
    }

    return (
        {
            'PREDIO-PERFIL': 1,
            'DESTINO-CONSULTA-VIGENTE': 2,
            'SNS-024': 1,
            'SNS-029': 2,
            'COSECHA-PTE': 1,
            'SNS-022': 1,
            'GLOBALGAP-IFA': 1,
            GRASP: 2,
            SMETA: 3,
            RAINFOREST: 4,
            'TESCO-NURTURE': 5,
        }[requisito.codigo_tramite] ?? 99
    );
}

export default function RoadmapIndex({
    predio,
    requisitos,
    progreso,
    cobertura_mvp = true,
}: Props) {
    const [filter, setFilter] = useState<Filter>('pendientes');

    if (!predio) {
        return (
            <>
                <Head title="Ruta de exportación" />
                <ResumenAvances />
                <main className="min-h-screen bg-slate-50 px-4 py-8 text-slate-900 sm:px-8">
                    <section className="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-10">
                        <span className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-emerald-200 bg-emerald-50 text-emerald-700">
                            <Sprout className="h-7 w-7" />
                        </span>
                        <h1 className="mt-5 text-2xl font-black text-slate-900">
                            Empecemos por tu predio
                        </h1>
                        <p className="mt-2 text-sm leading-relaxed font-medium text-slate-600">
                            Cuéntanos qué cultivas y a dónde quieres exportar.
                            Con eso prepararemos tus siguientes pasos
                            fitosanitarios.
                        </p>
                        <Link
                            href="/predio/crear"
                            className="mt-6 inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                        >
                            Registrar mi predio{' '}
                            <ArrowRight className="h-5 w-5" />
                        </Link>
                    </section>
                </main>
            </>
        );
    }

    const sortedRequirements = [...requisitos].sort((a, b) => {
        const stageDifference = etapaDe(a).orden - etapaDe(b).orden;
        return stageDifference || ordenPasoDe(a) - ordenPasoDe(b);
    });
    const completed = sortedRequirements.filter(
        (requirement) => requirement.estado === 'completado',
    ).length;
    const nextRequirement =
        sortedRequirements.find((requirement) =>
            ['en_revision', 'en_proceso'].includes(requirement.estado),
        ) ??
        sortedRequirements.find(
            (requirement) => requirement.estado !== 'completado',
        ) ??
        null;
    const visibleRequirements = sortedRequirements.filter((requirement) => {
        if (filter === 'pendientes') {
            return requirement.estado !== 'completado';
        }

        return filter !== 'completados' || requirement.estado === 'completado';
    });
    const etapasVisibles = Array.from(
        visibleRequirements
            .reduce((etapas, requirement) => {
                const etapa = etapaDe(requirement);
                const current = etapas.get(etapa.codigo) ?? {
                    ...etapa,
                    requisitos: [] as Requisito[],
                };
                current.requisitos.push(requirement);
                etapas.set(etapa.codigo, current);
                return etapas;
            }, new Map<string, EtapaRuta & { requisitos: Requisito[] }>())
            .values(),
    ).sort((a, b) => a.orden - b.orden);
    const etapasResumen = Array.from(
        sortedRequirements
            .reduce((etapas, requirement) => {
                const etapa = etapaDe(requirement);
                const current = etapas.get(etapa.codigo) ?? {
                    ...etapa,
                    requisitos: [] as Requisito[],
                };
                current.requisitos.push(requirement);
                etapas.set(etapa.codigo, current);
                return etapas;
            }, new Map<string, EtapaRuta & { requisitos: Requisito[] }>())
            .values(),
    ).sort((a, b) => a.orden - b.orden);

    const nextRequirementStatus = nextRequirement
        ? statusMeta[nextRequirement.estado]
        : null;
    const NextStatusIcon = nextRequirementStatus?.icon;

    return (
        <>
            <Head title="Ruta de exportación" />
            <main className="min-h-screen bg-slate-50 px-4 py-6 pb-28 text-slate-900 sm:px-8 sm:py-8">
                <div className="mx-auto max-w-4xl space-y-6 sm:space-y-8">
                    <header className="space-y-4">
                        <Link
                            href="/mis-rutas"
                            className="inline-flex min-h-11 items-center text-sm font-semibold text-emerald-800"
                        >
                            ← Mis rutas
                        </Link>
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h1 className="text-2xl font-bold text-slate-900 sm:text-3xl">
                                    {predio.cultivo} {predio.variedad}
                                </h1>
                                <p className="mt-2 text-sm text-slate-600">
                                    {predio.nombre_unidad} ·{' '}
                                    {predio.mercado_destino
                                        .replace(/\s*\(.*/, '')
                                        .replace(/^USA - /, '')}
                                </p>
                            </div>
                            <span className="rounded-full bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800">
                                {completed}/{requisitos.length} pasos ·{' '}
                                {progreso}%
                            </span>
                        </div>
                        <div className="flex flex-wrap gap-3">
                            <Link
                                href={`/mis-archivos?ruta=exportacion:${predio.id}&subir=1`}
                                className="inline-flex min-h-11 items-center rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white"
                            >
                                Subir archivos
                            </Link>
                            <Link
                                href={`/predio/crear?predio_id=${predio.id}`}
                                className="inline-flex min-h-11 items-center rounded-xl border bg-white px-4 text-sm font-semibold text-slate-600"
                            >
                                Editar o cambiar cultivo
                            </Link>
                            <Link
                                href={solicitarAyuda({
                                    query: { predio_id: predio.id },
                                })}
                                className="inline-flex min-h-11 items-center rounded-xl border bg-white px-4 text-sm font-semibold text-emerald-800"
                            >
                                Pedir ayuda
                            </Link>
                        </div>
                    </header>
                    {!cobertura_mvp && (
                        <p
                            role="status"
                            className="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900"
                        >
                            Esta combinación tiene información parcial. Puedes
                            organizarte y consultar al equipo antes de realizar
                            trámites.
                        </p>
                    )}
                    <details className="rounded-xl border bg-white p-4">
                        <summary className="min-h-11 cursor-pointer py-2 text-sm font-semibold text-slate-600">
                            Ver etapas y seguimiento
                        </summary>
                        <ol className="flex flex-wrap gap-2 py-3">
                            {etapasResumen.map((e) => (
                                <li key={e.codigo}>
                                    <a
                                        className="inline-flex min-h-11 items-center rounded-lg border px-3 text-sm text-emerald-800"
                                        href={`#etapa-${e.codigo}`}
                                    >
                                        {e.orden}.{' '}
                                        {e.nombre.replace(/^\d+\.\s*/, '')}
                                    </a>
                                </li>
                            ))}
                        </ol>
                        <ResumenAvances />
                    </details>
                    {/* Siguiente Paso Prioritario */}
                    {nextRequirement && (
                        <section className="rounded-2xl border border-l-4 border-slate-200 border-l-amber-500 bg-white p-5 shadow-sm sm:p-7">
                            <div className="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                                <div className="flex gap-4">
                                    <span className="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-amber-200 bg-amber-50 text-amber-700">
                                        {nextRequirement.estado ===
                                        'bloqueado' ? (
                                            <LockKeyhole className="h-6 w-6" />
                                        ) : (
                                            <Clock className="h-6 w-6" />
                                        )}
                                    </span>
                                    <div className="space-y-2">
                                        <p className="text-xs font-bold tracking-wider text-amber-700 uppercase">
                                            Tu siguiente paso prioritario
                                        </p>
                                        <h2 className="text-xl leading-snug font-black text-slate-900 sm:text-2xl">
                                            {nextRequirement.nombre}
                                        </h2>
                                        <p className="max-w-2xl text-xs leading-relaxed font-medium text-slate-600 sm:text-sm">
                                            {nextRequirement.origen_regla
                                                ?.explicacion ??
                                                'Revisa este paso para continuar con tu proceso de exportación.'}
                                        </p>
                                        {nextRequirementStatus && (
                                            <div className="pt-1">
                                                <span
                                                    className={`inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-semibold tracking-wide uppercase ${nextRequirementStatus.className}`}
                                                >
                                                    {NextStatusIcon && (
                                                        <NextStatusIcon className="h-3.5 w-3.5 shrink-0" />
                                                    )}
                                                    {
                                                        nextRequirementStatus.label
                                                    }
                                                </span>
                                            </div>
                                        )}
                                    </div>
                                </div>
                                <Link
                                    href={`/requisitos/${nextRequirement.id}`}
                                    className="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-xl bg-amber-600 px-6 text-sm font-bold text-white shadow-sm transition hover:bg-amber-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600"
                                >
                                    Ver qué hacer{' '}
                                    <ArrowRight className="h-5 w-5" />
                                </Link>
                            </div>
                        </section>
                    )}

                    {/* Contenedor Principal de Etapas */}
                    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div className="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 className="text-2xl font-black text-slate-900">
                                    Pasos de tu ruta
                                </h2>
                                <p className="mt-1 text-xs font-medium text-slate-600 sm:text-sm">
                                    Abre un paso para ver sus instrucciones y
                                    organizar documentos.
                                </p>
                            </div>
                            <div className="flex rounded-xl border border-slate-200 bg-slate-100 p-1 text-xs font-bold">
                                {(
                                    [
                                        ['todos', 'Todos'],
                                        ['pendientes', 'Por hacer'],
                                        ['completados', 'Listos'],
                                    ] as const
                                ).map(([value, label]) => (
                                    <button
                                        key={value}
                                        type="button"
                                        onClick={() => setFilter(value)}
                                        className={`min-h-10 cursor-pointer rounded-lg px-3.5 text-xs font-bold transition-colors ${
                                            filter === value
                                                ? 'bg-emerald-700 text-white shadow-xs'
                                                : 'text-slate-600 hover:bg-slate-200/60 hover:text-slate-900'
                                        }`}
                                    >
                                        {label}
                                    </button>
                                ))}
                            </div>
                        </div>

                        {/* Lista de Etapas con Conector Vertical */}
                        <div className="relative mt-8 space-y-8 pl-4 before:absolute before:top-4 before:bottom-4 before:left-[23px] before:w-0.5 before:bg-slate-300 sm:pl-6 sm:before:left-[31px]">
                            {etapasVisibles.map((etapa) => {
                                const allDone =
                                    etapa.requisitos.length > 0 &&
                                    etapa.requisitos.every(
                                        (r) => r.estado === 'completado',
                                    );
                                const hasInProgress = etapa.requisitos.some(
                                    (r) =>
                                        ['en_proceso', 'en_revision'].includes(
                                            r.estado,
                                        ),
                                );

                                return (
                                    <section
                                        key={etapa.codigo}
                                        id={`etapa-${etapa.codigo}`}
                                        className="relative rounded-2xl border border-slate-200 bg-slate-50/70 p-4 shadow-2xs sm:p-6"
                                    >
                                        {/* Nodo Indicador de la Etapa en la Guía Vertical */}
                                        <div
                                            className="absolute top-6 -left-[27px] z-10 flex h-6 w-6 items-center justify-center rounded-full border-2 bg-white shadow-xs transition-colors sm:-left-[35px]"
                                            style={{
                                                borderColor: allDone
                                                    ? '#16A34A'
                                                    : hasInProgress
                                                      ? '#D97706'
                                                      : '#CBD5E1',
                                            }}
                                        >
                                            <span
                                                className="h-2.5 w-2.5 rounded-full"
                                                style={{
                                                    backgroundColor: allDone
                                                        ? '#16A34A'
                                                        : hasInProgress
                                                          ? '#D97706'
                                                          : '#CBD5E1',
                                                }}
                                            />
                                        </div>

                                        <div className="border-b border-slate-200 pb-4">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <p className="text-xs font-bold tracking-wider text-emerald-800 uppercase">
                                                    Etapa {etapa.orden}
                                                </p>
                                                {allDone ? (
                                                    <span className="inline-flex items-center gap-1 rounded-md border border-emerald-300 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold tracking-wide text-emerald-800 uppercase">
                                                        <CheckCircle2 className="h-3.5 w-3.5" />{' '}
                                                        Etapa Lista
                                                    </span>
                                                ) : hasInProgress ? (
                                                    <span className="inline-flex items-center gap-1 rounded-md border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-xs font-bold tracking-wide text-amber-800 uppercase">
                                                        En Curso
                                                    </span>
                                                ) : null}
                                            </div>
                                            <h3 className="mt-1 text-lg font-black text-slate-900 sm:text-xl">
                                                {etapa.nombre.replace(
                                                    /^\d+\.\s*/,
                                                    '',
                                                )}
                                            </h3>
                                            <p className="mt-1 text-xs leading-relaxed font-medium text-slate-600 sm:text-sm">
                                                {etapa.descripcion}
                                            </p>
                                        </div>

                                        <div className="mt-4 space-y-3">
                                            {etapa.requisitos.map(
                                                (requirement, stepIndex) => {
                                                    const status =
                                                        statusMeta[
                                                            requirement.estado
                                                        ];
                                                    const StatusIcon =
                                                        status.icon;
                                                    const dueDate = formatDate(
                                                        requirement.fecha_limite,
                                                    );
                                                    const hasCost =
                                                        requirement.origen_regla
                                                            ?.costo?.tipo !==
                                                            'no_disponible' &&
                                                        Number(
                                                            requirement.costo_calculado,
                                                        ) > 0;
                                                    const fuenteEsSenasa =
                                                        requirement.origen_regla
                                                            ?.fuente
                                                            ?.autoridad ===
                                                        'SENASA';

                                                    return (
                                                        <article
                                                            key={requirement.id}
                                                            className="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs transition-colors hover:border-emerald-500 sm:p-5"
                                                        >
                                                            <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                                                <div className="flex min-w-0 gap-3.5">
                                                                    <span
                                                                        className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-black ${
                                                                            requirement.estado ===
                                                                            'completado'
                                                                                ? 'border border-emerald-300 bg-emerald-50 text-emerald-800'
                                                                                : 'border border-slate-200 bg-slate-100 text-slate-800'
                                                                        }`}
                                                                    >
                                                                        {requirement.estado ===
                                                                        'completado' ? (
                                                                            <Check className="h-5 w-5 stroke-[2.5]" />
                                                                        ) : (
                                                                            (ordenPasoDe(
                                                                                requirement,
                                                                            ) ??
                                                                            stepIndex +
                                                                                1)
                                                                        )}
                                                                    </span>
                                                                    <div className="min-w-0 space-y-1">
                                                                        <h4 className="text-base leading-snug font-black text-slate-900">
                                                                            {
                                                                                requirement.nombre
                                                                            }
                                                                        </h4>
                                                                        <div className="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs">
                                                                            <span
                                                                                className={`inline-flex items-center gap-1 rounded-md px-2.5 py-0.5 font-semibold tracking-wide uppercase ${status.className}`}
                                                                            >
                                                                                <StatusIcon className="h-3 w-3 shrink-0" />
                                                                                {
                                                                                    status.label
                                                                                }
                                                                            </span>
                                                                            {requirement.organizacion_documental && (
                                                                                <span
                                                                                    title={
                                                                                        requirement
                                                                                            .organizacion_documental
                                                                                            .mensaje
                                                                                    }
                                                                                    className={`rounded-md px-2.5 py-0.5 font-semibold tracking-wide uppercase ${documentOrganizationMeta[requirement.organizacion_documental.estado]}`}
                                                                                >
                                                                                    {
                                                                                        requirement
                                                                                            .organizacion_documental
                                                                                            .etiqueta
                                                                                    }{' '}
                                                                                    ·{' '}
                                                                                    {
                                                                                        requirement
                                                                                            .organizacion_documental
                                                                                            .total_documentos
                                                                                    }
                                                                                </span>
                                                                            )}
                                                                            {dueDate && (
                                                                                <span className="inline-flex items-center gap-1 font-medium text-slate-600">
                                                                                    <CalendarDays className="h-3.5 w-3.5 text-amber-600" />{' '}
                                                                                    Antes
                                                                                    del{' '}
                                                                                    {
                                                                                        dueDate
                                                                                    }
                                                                                </span>
                                                                            )}
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <Link
                                                                    href={`/requisitos/${requirement.id}`}
                                                                    className="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-800 transition hover:border-emerald-600 hover:bg-emerald-50/50 hover:text-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                                                                >
                                                                    Ver detalle
                                                                </Link>
                                                            </div>

                                                            <details className="group mt-4 border-t border-slate-200 pt-3">
                                                                <summary className="flex cursor-pointer list-none items-center justify-between text-xs font-bold text-emerald-800 hover:text-emerald-900">
                                                                    <span>
                                                                        ¿Por qué
                                                                        y qué
                                                                        necesito
                                                                        en
                                                                        campo?
                                                                    </span>
                                                                    <ChevronDown className="h-4 w-4 transition-transform group-open:rotate-180" />
                                                                </summary>
                                                                <div className="mt-3 space-y-3 text-xs leading-relaxed font-medium text-slate-600 sm:text-sm">
                                                                    {requirement
                                                                        .origen_regla
                                                                        ?.explicacion && (
                                                                        <p>
                                                                            {
                                                                                requirement
                                                                                    .origen_regla
                                                                                    .explicacion
                                                                            }
                                                                        </p>
                                                                    )}
                                                                    {(requirement
                                                                        .origen_regla
                                                                        ?.evidencias_esperadas
                                                                        ?.length ??
                                                                        0) >
                                                                        0 && (
                                                                        <div className="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                                                                            <p className="font-bold text-slate-900">
                                                                                Ten
                                                                                a
                                                                                la
                                                                                mano
                                                                                para
                                                                                este
                                                                                paso:
                                                                            </p>
                                                                            <ul className="mt-2 space-y-1 text-xs font-medium text-slate-700">
                                                                                {requirement.origen_regla?.evidencias_esperadas?.map(
                                                                                    (
                                                                                        evidence,
                                                                                    ) => (
                                                                                        <li
                                                                                            key={
                                                                                                evidence
                                                                                            }
                                                                                            className="flex items-center gap-1.5"
                                                                                        >
                                                                                            <span className="h-1.5 w-1.5 rounded-full bg-emerald-700" />
                                                                                            {readableEvidence(
                                                                                                evidence,
                                                                                            )}
                                                                                        </li>
                                                                                    ),
                                                                                )}
                                                                            </ul>
                                                                        </div>
                                                                    )}
                                                                    <div className="flex flex-wrap gap-x-4 gap-y-2">
                                                                        {hasCost && (
                                                                            <span className="inline-flex items-center gap-1.5 font-bold text-amber-800">
                                                                                <WalletCards className="h-4 w-4" />{' '}
                                                                                Costo
                                                                                aproximado:
                                                                                S/{' '}
                                                                                {Number(
                                                                                    requirement.costo_calculado,
                                                                                ).toFixed(
                                                                                    2,
                                                                                )}
                                                                            </span>
                                                                        )}
                                                                        {requirement
                                                                            .origen_regla
                                                                            ?.fuente
                                                                            ?.url && (
                                                                            <a
                                                                                className="inline-flex items-center gap-1.5 font-bold text-emerald-700 underline underline-offset-2 hover:text-emerald-800"
                                                                                href={
                                                                                    requirement
                                                                                        .origen_regla
                                                                                        .fuente
                                                                                        .url
                                                                                }
                                                                                target="_blank"
                                                                                rel="noreferrer"
                                                                            >
                                                                                <ShieldCheck className="h-4 w-4" />{' '}
                                                                                {fuenteEsSenasa
                                                                                    ? 'Consultar requisitos oficiales en SENASA'
                                                                                    : 'Abrir fuente oficial'}
                                                                            </a>
                                                                        )}
                                                                    </div>
                                                                    {fuenteEsSenasa && (
                                                                        <p className="text-xs font-medium text-slate-500">
                                                                            Se
                                                                            abrirá
                                                                            la
                                                                            consulta
                                                                            de
                                                                            SENASA.
                                                                            Selecciona
                                                                            “Exportación”
                                                                            y
                                                                            completa
                                                                            producto,
                                                                            origen
                                                                            y
                                                                            destino.
                                                                        </p>
                                                                    )}
                                                                    {requirement.origen_regla?.advertencias?.map(
                                                                        (
                                                                            warning,
                                                                        ) => (
                                                                            <p
                                                                                key={
                                                                                    warning
                                                                                }
                                                                                className="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-900"
                                                                            >
                                                                                {
                                                                                    warning
                                                                                }
                                                                            </p>
                                                                        ),
                                                                    )}
                                                                </div>
                                                            </details>
                                                        </article>
                                                    );
                                                },
                                            )}
                                        </div>
                                    </section>
                                );
                            })}
                        </div>
                    </section>

                    {/* Sección de Apoyo / Ayuda Rápida */}
                    <section
                        id="ayuda"
                        className="rounded-2xl border border-amber-200 bg-amber-50/70 p-5 shadow-2xs sm:p-6"
                    >
                        <div className="flex gap-3.5">
                            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-emerald-700 shadow-2xs">
                                <CircleHelp className="h-6 w-6" />
                            </span>
                            <div className="space-y-2">
                                <h2 className="text-xl font-black text-slate-900">
                                    ¿Necesitas apoyo en campo?
                                </h2>
                                <p className="text-xs leading-relaxed font-medium text-slate-600 sm:text-sm">
                                    No necesitas memorizar todos los términos
                                    técnicos. Te llevaremos al equipo con el
                                    paso actual ya identificado; tú decides si
                                    deseas compartir algún archivo.
                                </p>
                                <div className="pt-1">
                                    <Link
                                        href={
                                            nextRequirement
                                                ? solicitarAyuda({
                                                      query: {
                                                          requisito_roadmap_id:
                                                              nextRequirement.id,
                                                      },
                                                  })
                                                : solicitarAyuda()
                                        }
                                        className="inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-800 shadow-2xs hover:bg-slate-50"
                                    >
                                        <CircleHelp className="h-4 w-4 text-emerald-700" />{' '}
                                        {nextRequirement
                                            ? 'Pedir orientación para este paso'
                                            : 'Solicitar orientación'}
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}

RoadmapIndex.layout = {
    breadcrumbs: [
        { title: 'Inicio', href: '/dashboard' },
        { title: 'Mi roadmap', href: '/roadmap' },
    ],
};
