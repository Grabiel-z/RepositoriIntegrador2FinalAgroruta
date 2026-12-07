import { toast } from 'sonner';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import {
    ArrowLeft,
    CalendarDays,
    Check,
    CheckCircle2,
    ChevronDown,
    CircleAlert,
    Clock,
    Download,
    FileText,
    FolderArchive,
    LockKeyhole,
    ShieldCheck,
    Trash2,
    Upload,
    WalletCards,
} from 'lucide-react';
import { useConfirmation } from '@/hooks/use-confirmation';
import { destroy as eliminarDocumento } from '@/routes/documentos';
import { create as solicitarAyuda } from '@/routes/ayuda/solicitudes';

interface Requisito {
    predio_id: number;
    id: number;
    codigo_tramite: string;
    nombre: string;
    categoria: string;
    estado: 'completado' | 'en_revision' | 'en_proceso' | 'bloqueado';
    dependencia_codigo: string | null;
    fecha_limite: string | null;
    costo_calculado: number | string;
    documento_adjunto: string | null;
    origen_regla?: {
        ruta?: {
            etapa_nombre?: string | null;
            orden_paso?: number | null;
        } | null;
        explicacion?: string;
        evidencias_esperadas?: string[];
        documentos_organizacion?: DocumentoChecklist[];
        instruccion_productor?: {
            titulo?: string;
            resumen?: string;
            precondicion?: string;
            guia_centralizada?: GuiaCentralizada;
        };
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
    distrito: string;
    departamento: string;
}

interface Documento {
    id: number;
    titulo: string | null;
    tipo_documento_codigo: string | null;
    nombre_original: string;
    mime_type: string;
    tamano_bytes: number;
    fecha_documento: string | null;
    fecha_vencimiento: string | null;
    created_at: string | null;
}

interface DocumentoChecklist {
    codigo: string;
    nombre: string;
    detalle: string;
    nivel: 'principal' | 'condicional';
}

interface GuiaCentralizada {
    titulo?: string;
    responsable?: string;
    items?: Array<{
        titulo: string;
        detalle: string;
        estado: 'publicado' | 'confirmar_campana' | 'organizar';
    }>;
    nota?: string;
}

interface Props {
    requisito: Requisito;
    predio: Predio | null;
    documentos: Documento[];
    dependencia_nombre: string | null;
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

const evidenceLabels: Record<string, string> = {
    solicitud_vuce: 'La solicitud registrada',
    codigo_lugar_produccion: 'El código de tu lugar de producción',
    constancia_o_pago: 'La constancia o comprobante de pago',
    consulta_por_producto_origen_destino: 'La consulta oficial de requisitos',
    fecha_consulta: 'La fecha de la consulta',
    fuente_oficial: 'La fuente oficial consultada',
    exigencia_comprador: 'La exigencia escrita del comprador',
    plan_auditoria: 'El plan de auditoría',
    certificado_si_aplica: 'El certificado, si corresponde',
    identificacion_lote: 'La identificación del lote',
    registro_traslado: 'El registro de traslado',
    planta_asociada: 'Los datos de la planta asociada',
};

const guideStatusMeta: Record<
    NonNullable<GuiaCentralizada['items']>[number]['estado'],
    { label: string; className: string }
> = {
    publicado: {
        label: 'Publicado por la fuente',
        className: 'bg-emerald-50 text-emerald-800 border border-emerald-300',
    },
    confirmar_campana: {
        label: 'Confirmar para tu campaña',
        className: 'bg-amber-50 text-amber-900 border border-amber-300',
    },
    organizar: {
        label: 'Para organizar',
        className: 'bg-slate-100 text-slate-700 border border-slate-300',
    },
};

function formatDate(value: string | null): string | null {
    if (!value) return null;
    const date = new Date(`${value.slice(0, 10)}T12:00:00`);
    return Number.isNaN(date.getTime())
        ? null
        : new Intl.DateTimeFormat('es-PE', {
              day: 'numeric',
              month: 'long',
              year: 'numeric',
          }).format(date);
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function checklistDe(requisito?: Requisito | null): DocumentoChecklist[] {
    if (!requisito) return [];
    const checklist = requisito.origen_regla?.documentos_organizacion;

    if (checklist?.length) {
        return checklist;
    }

    return (requisito.origen_regla?.evidencias_esperadas ?? []).map(
        (evidence) => ({
            codigo: evidence,
            nombre: evidenceLabels[evidence] ?? evidence.replaceAll('_', ' '),
            detalle: 'Guarda una copia si corresponde a tu trámite.',
            nivel: 'principal' as const,
        }),
    );
}

export default function RequisitoShow({
    requisito,
    predio = null,
    documentos = [],
    dependencia_nombre = null,
}: Props) {
    const { confirmar, dialogo } = useConfirmation();
    const estadoKey = requisito?.estado ?? 'en_proceso';
    const status = statusMeta[estadoKey] ?? statusMeta.en_proceso;
    const StatusIcon = status.icon ?? FileText;
    const dueDate = formatDate(requisito?.fecha_limite ?? null);
    const checklist = checklistDe(requisito);
    const checklistVisible = checklist.slice(0, 3);
    const checklistAdicional = checklist.slice(3);
    const instruccion = requisito?.origen_regla?.instruccion_productor;
    const guia = instruccion?.guia_centralizada;
    const hasCost =
        requisito?.origen_regla?.costo?.tipo !== 'no_disponible' &&
        Number(requisito?.costo_calculado ?? 0) > 0;
    const fuenteEsSenasa =
        requisito?.origen_regla?.fuente?.autoridad?.includes('SENASA') ?? false;
    const [fileInputKey, setFileInputKey] = useState(0);
    const uploadForm = useForm({
        titulo: '',
        tipo_documento_codigo: '',
        archivo: null as File | null,
        fecha_documento: '',
        fecha_vencimiento: '',
        sin_vencimiento: false,
    });

    const submitDocument = () => {
        if (!requisito?.id) return;
        uploadForm.post(`/requisitos/${requisito.id}/documentos`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                uploadForm.reset();
                setFileInputKey((key) => key + 1);
            },
        });
    };

    const deleteDocument = (documento: Documento) => {
        confirmar(
            `¿Eliminar “${documento.titulo ?? documento.nombre_original}” de este paso?`,
            () =>
                router.delete(eliminarDocumento.url(documento.id), {
                    preserveScroll: true,
                }),
            {
                titulo: 'Eliminar documento',
                etiquetaConfirmar: 'Eliminar documento',
                destructiva: true,
            },
        );
    };

    const docsList = documentos ?? [];
    const cantidadPara = (codigo: string) =>
        docsList.filter(
            (documento) => documento.tipo_documento_codigo === codigo,
        ).length;
    const nombreTipoDocumento = (codigo: string | null) =>
        checklist.find((item) => item.codigo === codigo)?.nombre;

    return (
        <>
            <Head title={`${requisito?.nombre ?? 'Requisito'} | AgroRuta`} />
            <div className="bg-slate-50 px-4 pt-4 sm:px-8">
                <Link
                    className="inline-flex min-h-11 items-center rounded-lg border border-emerald-300 bg-white px-4 font-semibold text-emerald-800"
                    href={solicitarAyuda({
                        query: { requisito_roadmap_id: requisito.id },
                    })}
                >
                    Pedir ayuda sobre este paso
                </Link>
                <a
                    href="#mis-documentos"
                    className="ml-3 inline-flex min-h-11 items-center rounded-lg bg-emerald-700 px-4 font-semibold text-white"
                >
                    Subir documento
                </a>
            </div>
            <main className="min-h-screen bg-slate-50 px-4 py-6 pb-28 text-slate-900 sm:px-8 sm:py-8">
                <div className="mx-auto max-w-4xl space-y-6 sm:space-y-8">
                    <form
                        className="flex flex-wrap items-center gap-3 rounded-xl border bg-white p-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            const form = new FormData(e.currentTarget);
                            router.patch(
                                `/requisitos/${requisito.id}/estado`,
                                {
                                    estado: String(form.get('estado')),
                                    estado_esperado: requisito.estado,
                                },
                                {
                                    preserveScroll: true,
                                    onError: (errors) =>
                                        toast.error(
                                            Object.values(errors).join(' '),
                                        ),
                                },
                            );
                        }}
                    >
                        <label className="grid gap-1 text-sm font-semibold">
                            Actualizar estado
                            <select
                                name="estado"
                                defaultValue={
                                    requisito.estado === 'bloqueado'
                                        ? 'en_proceso'
                                        : requisito.estado
                                }
                                className="min-h-11 rounded-lg border p-2"
                            >
                                <option value="en_proceso">En proceso</option>
                                <option value="en_revision">En revisión</option>
                                <option value="completado">Completado</option>
                            </select>
                        </label>
                        <button className="min-h-11 rounded-lg bg-emerald-700 px-4 text-white">
                            Guardar estado
                        </button>
                        <p className="text-xs text-slate-600">
                            El sistema conserva el historial y comprueba las
                            dependencias antes de completar.
                        </p>
                    </form>
                    {/* Botón de Retorno */}
                    <div>
                        <Link
                            href={`/roadmap?predio_id=${predio?.id ?? requisito.predio_id}`}
                            className="inline-flex min-h-12 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-bold text-slate-700 shadow-2xs transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                        >
                            <ArrowLeft className="h-4 w-4" /> Volver a mi ruta
                            de exportación
                        </Link>
                    </div>

                    {/* Bloque 1: Cabecera del Requisito */}
                    <section className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div className="space-y-2">
                                <span
                                    className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1 text-xs font-semibold tracking-wide uppercase ${status.className}`}
                                >
                                    <StatusIcon className="h-3.5 w-3.5 shrink-0" />
                                    {status.label}
                                </span>
                                {requisito?.origen_regla?.ruta
                                    ?.etapa_nombre && (
                                    <p className="text-xs font-bold tracking-wider text-emerald-800 uppercase">
                                        Ruta de exportación ·{' '}
                                        {
                                            requisito.origen_regla.ruta
                                                .etapa_nombre
                                        }
                                    </p>
                                )}
                                <h1 className="text-2xl font-black tracking-tight text-slate-900 sm:text-3xl">
                                    {requisito?.nombre ??
                                        'Detalle del Requisito'}
                                </h1>
                                <p className="text-sm font-medium text-slate-600">
                                    Para el predio{' '}
                                    <strong className="text-slate-900">
                                        {predio?.nombre_unidad ??
                                            'seleccionado'}
                                    </strong>
                                    {predio
                                        ? ` (${predio.distrito}, ${predio.departamento})`
                                        : ''}
                                    .
                                </p>
                            </div>
                            {dueDate && (
                                <span className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-bold text-slate-700">
                                    <CalendarDays className="h-4 w-4 text-amber-600" />{' '}
                                    Antes del {dueDate}
                                </span>
                            )}
                        </div>
                    </section>

                    {/* Alerta de Bloqueo */}
                    {requisito?.estado === 'bloqueado' && (
                        <section
                            className="flex gap-3.5 rounded-2xl border border-red-300 bg-red-50 p-5 text-red-900 shadow-sm"
                            role="alert"
                        >
                            <LockKeyhole className="mt-0.5 h-6 w-6 shrink-0 text-red-600" />
                            <div className="space-y-1">
                                <p className="text-base font-bold">
                                    Este paso depende de un trámite anterior
                                </p>
                                <p className="text-xs leading-relaxed font-medium text-red-800 sm:text-sm">
                                    {dependencia_nombre
                                        ? `Antes debes completar: ${dependencia_nombre}.`
                                        : 'Completa primero el requisito previo indicado en tu roadmap fitosanitario.'}
                                </p>
                            </div>
                        </section>
                    )}

                    {/* Bloque 2: Indicaciones y Guía Operativa */}
                    <section className="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
                        <div className="flex gap-4">
                            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700">
                                <Check className="h-6 w-6 stroke-[2.5]" />
                            </span>
                            <div className="space-y-1.5">
                                <p className="text-xs font-bold tracking-wider text-emerald-800 uppercase">
                                    ¿Qué debes hacer?
                                </p>
                                <h2 className="text-xl font-black text-slate-900">
                                    {instruccion?.titulo ??
                                        'Revisa y organiza este paso'}
                                </h2>
                                <p className="text-xs leading-relaxed font-medium text-slate-600 sm:text-sm">
                                    {instruccion?.resumen ??
                                        requisito?.origen_regla?.explicacion ??
                                        'Revisa los requisitos antes de avanzar con tu proceso de exportación.'}
                                </p>
                                {instruccion?.precondicion &&
                                    requisito?.estado !== 'bloqueado' && (
                                        <p className="mt-2 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs font-bold text-amber-900">
                                            Antes de continuar:{' '}
                                            {instruccion.precondicion}
                                        </p>
                                    )}
                            </div>
                        </div>

                        {/* Guía Centralizada si aplica */}
                        {guia?.items?.length ? (
                            <section
                                className="space-y-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-5"
                                aria-labelledby="guia-centralizada"
                            >
                                <div className="flex gap-3">
                                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700">
                                        <FileText className="h-5 w-5" />
                                    </span>
                                    <div>
                                        <p className="text-xs font-bold tracking-wider text-emerald-800 uppercase">
                                            Guía centralizada
                                        </p>
                                        <h3
                                            id="guia-centralizada"
                                            className="mt-0.5 text-base font-black text-slate-900 sm:text-lg"
                                        >
                                            {guia.titulo ??
                                                'Lo que necesitas preparar'}
                                        </h3>
                                        {guia.responsable && (
                                            <p className="text-xs font-medium text-slate-600">
                                                <strong className="text-slate-900">
                                                    Responsable:
                                                </strong>{' '}
                                                {guia.responsable}
                                            </p>
                                        )}
                                    </div>
                                </div>
                                <ul className="space-y-2.5">
                                    {guia.items.map((item) => {
                                        const meta = guideStatusMeta[
                                            item.estado
                                        ] ?? {
                                            label: 'Informativo',
                                            className:
                                                'bg-slate-100 text-slate-700 border border-slate-300',
                                        };

                                        return (
                                            <li
                                                key={item.titulo}
                                                className="space-y-1 rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs"
                                            >
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <p className="text-xs font-bold text-slate-900 sm:text-sm">
                                                        {item.titulo}
                                                    </p>
                                                    <span
                                                        className={`rounded-md px-2.5 py-0.5 text-xs font-bold tracking-wide uppercase ${meta.className}`}
                                                    >
                                                        {meta.label}
                                                    </span>
                                                </div>
                                                <p className="text-xs leading-relaxed font-medium text-slate-600">
                                                    {item.detalle}
                                                </p>
                                            </li>
                                        );
                                    })}
                                </ul>
                                {guia.nota && (
                                    <p className="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-bold text-amber-900">
                                        {guia.nota}
                                    </p>
                                )}
                            </section>
                        ) : null}

                        {/* Checklist de Documentos y Evidencias */}
                        <div className="space-y-4 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div className="space-y-0.5">
                                    <p className="text-sm font-bold text-slate-900 sm:text-base">
                                        Documentos y evidencias para organizar
                                    </p>
                                    <p className="text-xs font-medium text-slate-600">
                                        Empieza por estos. Los condicionales
                                        dependen de cómo avance tu trámite.
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <a
                                        href="#mis-documentos"
                                        className="inline-flex min-h-10 items-center rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-bold text-slate-700 shadow-2xs hover:bg-slate-100 hover:text-slate-900"
                                    >
                                        Subir archivo aquí
                                    </a>
                                    <Link
                                        href={`/mis-archivos?ruta=exportacion:${predio?.id ?? requisito.predio_id}`}
                                        className="inline-flex min-h-10 items-center rounded-xl bg-emerald-700 px-3.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-800"
                                    >
                                        Ver todos mis archivos
                                    </Link>
                                </div>
                            </div>

                            {checklistVisible.length > 0 ? (
                                <ul className="space-y-3">
                                    {checklistVisible.map((item) => {
                                        const cantidad = cantidadPara(
                                            item.codigo,
                                        );

                                        return (
                                            <li
                                                key={item.codigo}
                                                className="flex gap-3.5 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
                                            >
                                                <span
                                                    className={`mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full ${
                                                        cantidad > 0
                                                            ? 'border border-emerald-300 bg-emerald-50 text-emerald-800'
                                                            : 'border border-slate-200 bg-slate-100 text-slate-700'
                                                    }`}
                                                >
                                                    <Check className="h-4 w-4 stroke-[2.5]" />
                                                </span>
                                                <div className="min-w-0 flex-1 space-y-1">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <p className="text-xs font-bold text-slate-900 sm:text-sm">
                                                            {item.nombre}
                                                        </p>
                                                        {item.nivel ===
                                                            'condicional' && (
                                                            <span className="rounded-md border border-amber-300 bg-amber-50 px-2 py-0.5 text-xs font-bold tracking-wide text-amber-900 uppercase">
                                                                Si corresponde
                                                            </span>
                                                        )}
                                                    </div>
                                                    <p className="text-xs leading-relaxed font-medium text-slate-600">
                                                        {item.detalle}
                                                    </p>
                                                    <p
                                                        className={`text-xs font-bold ${cantidad > 0 ? 'text-emerald-700' : 'text-slate-500'}`}
                                                    >
                                                        {cantidad > 0
                                                            ? `${cantidad} archivo(s) guardado(s)`
                                                            : 'Pendiente de organizar'}
                                                    </p>
                                                </div>
                                            </li>
                                        );
                                    })}
                                </ul>
                            ) : (
                                <p className="text-xs font-medium text-slate-600">
                                    Guarda la información de tu predio y los
                                    documentos que solicite la entidad o
                                    comprador.
                                </p>
                            )}

                            {checklistAdicional.length > 0 && (
                                <details className="group border-t border-slate-200 pt-3">
                                    <summary className="flex cursor-pointer list-none items-center justify-between text-xs font-bold text-emerald-800 hover:text-emerald-900">
                                        <span>
                                            Ver documentos o evidencias
                                            adicionales
                                        </span>
                                        <ChevronDown className="h-4 w-4 transition-transform group-open:rotate-180" />
                                    </summary>
                                    <ul className="mt-3 space-y-2 text-xs font-medium text-slate-600">
                                        {checklistAdicional.map((item) => (
                                            <li
                                                key={item.codigo}
                                                className="rounded-lg border border-slate-200 bg-white px-3 py-2"
                                            >
                                                <strong className="text-slate-900">
                                                    {item.nombre}:
                                                </strong>{' '}
                                                {item.detalle}
                                            </li>
                                        ))}
                                    </ul>
                                </details>
                            )}

                            <p className="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-900">
                                Esta lista te ayuda a organizarte. Confirma los
                                documentos exigidos antes de presentar el
                                trámite en SENASA/VUCE.
                            </p>
                        </div>
                    </section>

                    {/* Bloque 3: Zona de Carga y Gestión de Archivos */}
                    <section
                        id="mis-documentos"
                        className="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7"
                    >
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div className="space-y-1">
                                <p className="text-xs font-bold tracking-wider text-emerald-800 uppercase">
                                    Expediente Privado
                                </p>
                                <h2 className="text-xl font-black text-slate-900">
                                    Guarda tus archivos organizados
                                </h2>
                                <p className="max-w-2xl text-xs leading-relaxed font-medium text-slate-600 sm:text-sm">
                                    AgroRuta almacena tu copia privada para que
                                    la tengas disponible en campo o auditoría.
                                </p>
                            </div>
                            <span className="inline-flex w-fit items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-bold text-slate-800">
                                <FolderArchive className="h-4 w-4 text-emerald-700" />
                                {documentos.length} archivo
                                {documentos.length === 1 ? '' : 's'}
                            </span>
                        </div>

                        {/* Dropzone Container */}
                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                submitDocument();
                            }}
                            className="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/60 p-5 transition-colors hover:bg-emerald-50/30 sm:p-6"
                        >
                            <div className="grid gap-4 sm:grid-cols-2">
                                <label className="block text-xs font-bold tracking-wider text-slate-800 uppercase">
                                    Nombre para reconocerlo
                                    <input
                                        value={uploadForm.data.titulo}
                                        onChange={(event) =>
                                            uploadForm.setData(
                                                'titulo',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={100}
                                        placeholder="Ej.: Solicitud VUCE o Dictamen"
                                        className="mt-1.5 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium text-slate-900 shadow-2xs outline-none placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                    />
                                </label>
                                <label className="block text-xs font-bold tracking-wider text-slate-800 uppercase">
                                    Relacionarlo con{' '}
                                    <span className="font-medium text-slate-500 lowercase">
                                        (opcional)
                                    </span>
                                    <select
                                        value={
                                            uploadForm.data
                                                .tipo_documento_codigo
                                        }
                                        onChange={(event) =>
                                            uploadForm.setData(
                                                'tipo_documento_codigo',
                                                event.target.value,
                                            )
                                        }
                                        className="mt-1.5 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium text-slate-900 shadow-2xs outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                    >
                                        <option value="">
                                            Otro documento de este paso
                                        </option>
                                        {checklist.map((item) => (
                                            <option
                                                key={item.codigo}
                                                value={item.codigo}
                                            >
                                                {item.nombre}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                <label className="block text-xs font-bold tracking-wider text-slate-800 uppercase">
                                    Archivo (Foto o Documento)
                                    <input
                                        key={fileInputKey}
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv,.txt,.json,.geojson,.kml,.kmz"
                                        onChange={(event) =>
                                            uploadForm.setData(
                                                'archivo',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                        className="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-900 shadow-2xs file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1 file:text-xs file:font-bold file:text-emerald-800 hover:file:bg-emerald-100"
                                    />
                                </label>
                                <label className="block text-xs font-bold tracking-wider text-slate-800 uppercase">
                                    Fecha del documento{' '}
                                    <span className="font-medium text-slate-500 lowercase">
                                        (opcional)
                                    </span>
                                    <input
                                        type="date"
                                        value={uploadForm.data.fecha_documento}
                                        onChange={(event) =>
                                            uploadForm.setData(
                                                'fecha_documento',
                                                event.target.value,
                                            )
                                        }
                                        className="mt-1.5 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium text-slate-900 shadow-2xs outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                    />
                                </label>
                                <label className="block text-xs font-bold tracking-wider text-slate-800 uppercase sm:col-span-2">
                                    Vence el{' '}
                                    <span className="font-medium text-slate-500 lowercase">
                                        (opcional)
                                    </span>
                                    <input
                                        type="date"
                                        value={
                                            uploadForm.data.fecha_vencimiento
                                        }
                                        onChange={(event) =>
                                            uploadForm.setData(
                                                'fecha_vencimiento',
                                                event.target.value,
                                            )
                                        }
                                        className="mt-1.5 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium text-slate-900 shadow-2xs outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                    />
                                </label>
                            </div>

                            <label className="flex min-h-11 items-center gap-3 text-sm">
                                <input
                                    type="checkbox"
                                    checked={uploadForm.data.sin_vencimiento}
                                    onChange={(e) => {
                                        uploadForm.setData(
                                            'sin_vencimiento',
                                            e.target.checked,
                                        );
                                        if (e.target.checked)
                                            uploadForm.setData(
                                                'fecha_vencimiento',
                                                '',
                                            );
                                    }}
                                />
                                El documento declara que no tiene caducidad
                            </label>
                            {(uploadForm.errors.archivo ||
                                uploadForm.errors.fecha_vencimiento) && (
                                <p className="mt-3 rounded-xl border border-red-300 bg-red-50 px-3.5 py-2 text-xs font-bold text-red-900">
                                    {uploadForm.errors.archivo ??
                                        uploadForm.errors.fecha_vencimiento}
                                </p>
                            )}

                            <div className="mt-5 flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <p className="text-xs font-medium text-slate-500">
                                    PDF, imágenes, Word, Excel o mapas · máximo
                                    15 MB por archivo.
                                </p>
                                <button
                                    type="submit"
                                    disabled={
                                        uploadForm.processing ||
                                        !uploadForm.data.archivo
                                    }
                                    className="inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-700 px-6 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <Upload className="h-4 w-4" />{' '}
                                    {uploadForm.processing
                                        ? 'Guardando archivo…'
                                        : 'Guardar documento privado'}
                                </button>
                            </div>
                        </form>

                        {/* Lista de Documentos Guardados */}
                        {documentos.length > 0 ? (
                            <div className="space-y-3">
                                <p className="text-xs font-bold tracking-wider text-emerald-800 uppercase">
                                    Archivos guardados en este paso:
                                </p>
                                {documentos.map((documento) => (
                                    <article
                                        key={documento.id}
                                        className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="flex min-w-0 gap-3.5">
                                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700">
                                                <FileText className="h-5 w-5" />
                                            </span>
                                            <div className="min-w-0 space-y-0.5">
                                                <h3 className="truncate text-sm font-bold text-slate-900">
                                                    {documento.titulo ??
                                                        documento.nombre_original}
                                                </h3>
                                                <p className="truncate text-xs font-medium text-slate-500">
                                                    {documento.nombre_original}{' '}
                                                    ·{' '}
                                                    {formatFileSize(
                                                        documento.tamano_bytes,
                                                    )}
                                                    {documento.fecha_vencimiento
                                                        ? ` · Vence: ${formatDate(documento.fecha_vencimiento)}`
                                                        : ''}
                                                </p>
                                                {nombreTipoDocumento(
                                                    documento.tipo_documento_codigo,
                                                ) && (
                                                    <p className="text-xs font-bold text-emerald-700">
                                                        Relacionado con:{' '}
                                                        {nombreTipoDocumento(
                                                            documento.tipo_documento_codigo,
                                                        )}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                        <div className="flex gap-2">
                                            <a
                                                href={`/documentos/${documento.id}/descargar`}
                                                className="inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-bold text-slate-700 shadow-2xs hover:bg-slate-100 hover:text-slate-900"
                                            >
                                                <Download className="h-4 w-4" />{' '}
                                                Descargar
                                            </a>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    deleteDocument(documento)
                                                }
                                                className="inline-flex min-h-10 cursor-pointer items-center justify-center rounded-xl border border-red-200 bg-red-50 px-3 text-xs font-bold text-red-700 hover:bg-red-100"
                                                aria-label={`Eliminar ${documento.titulo ?? documento.nombre_original}`}
                                            >
                                                <Trash2 className="h-4 w-4" />
                                            </button>
                                        </div>
                                    </article>
                                ))}
                            </div>
                        ) : (
                            <p className="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-xs leading-relaxed font-medium text-slate-500">
                                Todavía no guardaste archivos en este paso. Sube
                                una foto o copia cuando tengas los documentos a
                                la mano.
                            </p>
                        )}
                    </section>

                    {/* Bloque 4: Fuentes Oficiales y Costos */}
                    {(hasCost ||
                        (requisito?.origen_regla?.advertencias?.length ?? 0) >
                            0 ||
                        requisito?.origen_regla?.fuente) && (
                        <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-7">
                            <h2 className="text-lg font-black text-slate-900">
                                Información y Fuentes Oficiales
                            </h2>
                            <div className="space-y-3 text-sm text-slate-600">
                                {hasCost && (
                                    <div className="flex gap-3 rounded-xl border border-amber-300 bg-amber-50 p-3.5 text-amber-900">
                                        <WalletCards className="h-5 w-5 shrink-0 text-amber-700" />
                                        <p className="text-xs font-medium sm:text-sm">
                                            <strong className="font-bold">
                                                Costo oficial estimado:
                                            </strong>{' '}
                                            S/{' '}
                                            {Number(
                                                requisito?.costo_calculado ?? 0,
                                            ).toFixed(2)}
                                            . Confírmalo antes de realizar el
                                            pago en el Banco de la Nación o
                                            VUCE.
                                        </p>
                                    </div>
                                )}
                                {requisito?.origen_regla?.advertencias?.map(
                                    (warning) => (
                                        <div
                                            key={warning}
                                            className="flex gap-3 rounded-xl border border-amber-300 bg-amber-50 p-3.5 text-amber-900"
                                        >
                                            <CircleAlert className="h-5 w-5 shrink-0 text-amber-700" />
                                            <p className="text-xs font-medium sm:text-sm">
                                                {warning}
                                            </p>
                                        </div>
                                    ),
                                )}
                                {requisito?.origen_regla?.fuente && (
                                    <div className="flex gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-slate-600">
                                        <ShieldCheck className="h-6 w-6 shrink-0 text-emerald-700" />
                                        <div className="space-y-1">
                                            <p className="text-sm font-bold text-slate-900">
                                                Fuente Oficial:{' '}
                                                {
                                                    requisito.origen_regla
                                                        .fuente.autoridad
                                                }
                                            </p>
                                            <p className="text-xs font-medium text-slate-600">
                                                {
                                                    requisito.origen_regla
                                                        .fuente.titulo
                                                }
                                            </p>
                                            {requisito.origen_regla.fuente
                                                .url && (
                                                <a
                                                    href={
                                                        requisito.origen_regla
                                                            .fuente.url
                                                    }
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-block pt-1 text-xs font-bold text-emerald-700 underline underline-offset-2 hover:text-emerald-800"
                                                >
                                                    {fuenteEsSenasa
                                                        ? 'Consultar requisitos en portal SENASA'
                                                        : 'Abrir portal oficial'}
                                                </a>
                                            )}
                                        </div>
                                    </div>
                                )}
                            </div>
                        </section>
                    )}

                    {/* Bloque 5: Detalles Técnicos */}
                    <details className="group rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                        <summary className="flex cursor-pointer list-none items-center justify-between text-xs font-bold text-emerald-800 hover:text-emerald-900">
                            <span>Ver información técnica normativa</span>
                            <ChevronDown className="h-4 w-4 transition-transform group-open:rotate-180" />
                        </summary>
                        <div className="mt-4 space-y-2 border-t border-slate-200 pt-4 text-xs font-medium text-slate-600">
                            <p>
                                <strong className="text-slate-900">
                                    Código de trámite:
                                </strong>{' '}
                                {requisito?.codigo_tramite ?? '-'}
                            </p>
                            {requisito?.origen_regla?.ruta?.orden_paso && (
                                <p>
                                    <strong className="text-slate-900">
                                        Paso en la etapa:
                                    </strong>{' '}
                                    {requisito.origen_regla.ruta.orden_paso}
                                </p>
                            )}
                            <p>
                                <strong className="text-slate-900">
                                    Categoría:
                                </strong>{' '}
                                {requisito?.categoria ?? '-'}
                            </p>
                            {requisito?.dependencia_codigo && (
                                <p>
                                    <strong className="text-slate-900">
                                        Trámite dependiente de:
                                    </strong>{' '}
                                    {requisito.dependencia_codigo}
                                </p>
                            )}
                            {requisito?.documento_adjunto && (
                                <p className="flex items-center gap-1.5">
                                    <FileText className="h-4 w-4 text-emerald-700" />{' '}
                                    Archivo de referencia:{' '}
                                    {requisito.documento_adjunto}
                                </p>
                            )}
                        </div>
                    </details>
                </div>
            </main>

            {dialogo}
        </>
    );
}
