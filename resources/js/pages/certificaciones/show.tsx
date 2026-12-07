import { toast } from 'sonner';
import CargaRapida from '@/components/carga-rapida';
import VigenciaCertificacion from '@/components/vigencia-certificacion';
import AplicabilidadDocumental from '@/components/aplicabilidad-documental';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import {
    AlertCircle,
    ArrowLeft,
    Check,
    ChevronDown,
    ChevronRight,
    CircleAlert,
    Clock,
    Download,
    FileCheck2,
    FileUp,
    FolderCheck,
    Info,
    LockKeyhole,
    ShieldCheck,
    Trash2,
    Upload,
} from 'lucide-react';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useConfirmation } from '@/hooks/use-confirmation';
import { destroy as eliminarDocumento } from '@/routes/certificaciones/documentos';
import { create as solicitarAyuda } from '@/routes/ayuda/solicitudes';

type PasoEstado = 'por_organizar' | 'en_proceso' | 'organizado';

interface DocumentoEsperado {
    codigo: string;
    nombre: string;
}

interface Documento {
    id: number;
    titulo: string | null;
    tipo_documento_codigo: string | null;
    nombre_original: string;
    fecha_documento: string | null;
    fecha_vencimiento: string | null;
}

interface Paso {
    id: number;
    codigo: string;
    nombre: string;
    descripcion: string;
    orden: number;
    estado: PasoEstado;
    exclusiones?: Record<string, string> | null;
    documentos_esperados: DocumentoEsperado[];
    fuentes?: { titulo: string; url: string }[];
    documentos: Documento[];
}

interface Certificacion {
    id: number;
    codigo: string;
    nombre: string;
    estado: string;
    entidad_certificadora: string | null;
    numero_certificado: string | null;
    fecha_emision: string | null;
    fecha_vencimiento: string | null;
    exigida_por_comprador: boolean;
    alcance: {
        cultivo?: string | null;
        variedad?: string | null;
        predio?: string | null;
        tipo_organizacion?: string | null;
        fuentes?: { titulo: string; url: string }[];
    } | null;
    organizacion: {
        nombre: string;
        tipo: string;
        cantidad_miembros: number | null;
    };
    predio: {
        id: number;
        nombre_unidad: string;
        cultivo: string;
        variedad: string;
    } | null;
    pasos: Paso[];
}

interface GestionExterna {
    tipo: 'sin_pago' | 'pago_externo';
    titulo: string;
    descripcion: string;
    accion: string;
    fuente: { titulo: string; url: string };
}

const humanize = (value: string) =>
    value
        .replaceAll('_', ' ')
        .replace(/\b\w/g, (letter) => letter.toUpperCase());

const guiaPorCertificacion = (codigoPaso: string) => {
    if (codigoPaso.startsWith('BPA-')) {
        return 'Esta guía organiza la evidencia que SENASA puede revisar en la verificación del predio. El sello se obtiene únicamente mediante el proceso y la evaluación que corresponda.';
    }

    if (codigoPaso.startsWith('ORG-')) {
        return 'Para producción orgánica, confirma el alcance con una certificadora autorizada por SENASA. Si trabajas con un Sistema de Garantía Participativo, revisa que el alcance sea el aplicable a tu mercado.';
    }

    if (codigoPaso.startsWith('GG-')) {
        return 'Para GLOBALG.A.P., usa siempre el Reglamento General, los Principios y Criterios y el checklist vigentes para tu alcance. La certificadora aprobada confirma el cumplimiento en auditoría.';
    }

    if (codigoPaso.startsWith('FT-')) {
        return 'Para Fairtrade, reúne evidencia verificable de la organización, las personas, el ambiente y la trazabilidad. FLOCERT confirma el cumplimiento durante su proceso de auditoría.';
    }

    if (codigoPaso.startsWith('RA-')) {
        return 'Para Rainforest Alliance, el alcance registrado en MyRA/RACP determina los requisitos aplicables. Conserva la evidencia usada para completar la solicitud y atender la auditoría.';
    }

    return 'Organiza evidencia clara, vigente y vinculada a este paso antes de presentarla a la entidad certificadora.';
};

const gestionExternaPorPaso = (codigoPaso: string): GestionExterna | null => {
    const gestiones: Record<string, GestionExterna> = {
        'BPA-VERIFICACION': {
            tipo: 'sin_pago',
            titulo: 'Sello BPA: sin pago en AgroRuta',
            descripcion:
                'SENASA informa que el Sello de Buenas Prácticas Agrícolas es gratuito. AgroRuta no solicita tarjeta, datos bancarios ni cobra por la verificación.',
            accion: 'Coordina la solicitud y la visita directamente con SENASA; guarda aquí la solicitud y el acta resultante.',
            fuente: {
                titulo: 'Consultar el Sello BPA de SENASA',
                url: 'https://www.gob.pe/institucion/senasa/campa%C3%B1as/129101-sello-de-buenas-practicas-agricolas-bpa-del-senasa',
            },
        },
        'ORG-ALCANCE': {
            tipo: 'pago_externo',
            titulo: 'Cotización y contrato con certificadora externa',
            descripcion:
                'La certificadora autorizada define el precio según el alcance, predios, modalidad individual o grupal e inspección. AgroRuta no procesa este pago.',
            accion: 'Solicita cotizaciones, firma el contrato y paga únicamente por el canal indicado en la factura de la certificadora elegida. Guarda la cotización, contrato y comprobante como evidencia.',
            fuente: {
                titulo: 'Consultar producción orgánica en SENASA',
                url: 'https://www.gob.pe/institucion/senasa/campa%C3%B1as/11030-produccion-organica',
            },
        },
        'GG-ALCANCE': {
            tipo: 'pago_externo',
            titulo: 'Costo gestionado con el organismo certificador',
            descripcion:
                'GLOBALG.A.P. indica que el costo puede incluir implementación, servicio de auditoría del organismo certificador y tarifas de registro o licencia. El monto depende del predio y alcance.',
            accion: 'Solicita una cotización a un organismo certificador aprobado. Recibirás y pagarás la factura por el canal que ese organismo indique; no se paga dentro de AgroRuta.',
            fuente: {
                titulo: 'Consultar proceso y costos de GLOBALG.A.P.',
                url: 'https://globalgap.org/producers/',
            },
        },
        'FT-APLICACION': {
            tipo: 'pago_externo',
            titulo: 'Tasa de aplicación y certificación externa',
            descripcion:
                'Fairtrade/FLOCERT define las tarifas según el tipo y tamaño de la organización y el alcance. La aplicación genera instrucciones propias de FLOCERT; AgroRuta no recibe pagos.',
            accion: 'Sigue únicamente la factura o las instrucciones de pago recibidas desde FLOCERT. Guarda el comprobante de la tasa en este paso, sin registrar datos de tarjeta en AgroRuta.',
            fuente: {
                titulo: 'Consultar proceso de FLOCERT',
                url: 'https://www.flocert.net/how-to-join-fairtrade/',
            },
        },
        'RA-CAF': {
            tipo: 'pago_externo',
            titulo: 'Cotización y contrato con ente certificador',
            descripcion:
                'El ente certificador autorizado cotiza la auditoría y certificación según el alcance. Luego del contrato, la relación se confirma en la plataforma oficial mediante el handshake.',
            accion: 'Solicita la cotización, firma el contrato y paga solo según la factura del ente certificador elegido. AgroRuta solo conserva la evidencia documental de esa gestión.',
            fuente: {
                titulo: 'Consultar el proceso de Rainforest Alliance',
                url: 'https://knowledge.rainforest-alliance.org/docs/certification-process-timelines',
            },
        },
    };

    return gestiones[codigoPaso] ?? null;
};

function PasoCard({
    paso,
    inicial = false,
}: {
    paso: Paso;
    inicial?: boolean;
}) {
    const { confirmar, dialogo } = useConfirmation();
    const [open, setOpen] = useState(inicial);
    const [detailsOpen, setDetailsOpen] = useState(false);
    const [showUpload, setShowUpload] = useState(false);
    const uploadForm = useForm<{
        titulo: string;
        tipo_documento_codigo: string;
        archivo: File | null;
        fecha_documento: string;
        fecha_vencimiento: string;
        sin_vencimiento: boolean;
    }>({
        titulo: '',
        tipo_documento_codigo: paso.documentos_esperados[0]?.codigo ?? '',
        archivo: null,
        fecha_documento: '',
        fecha_vencimiento: '',
        sin_vencimiento: false,
    });

    const allExpected =
        paso.documentos_esperados.length > 0 &&
        paso.documentos_esperados.every((item) =>
            paso.documentos.some(
                (documento) => documento.tipo_documento_codigo === item.codigo,
            ),
        );

    const uploadedExpected = paso.documentos_esperados.filter((item) =>
        paso.documentos.some(
            (documento) => documento.tipo_documento_codigo === item.codigo,
        ),
    ).length;
    const gestionExterna = gestionExternaPorPaso(paso.codigo);
    const fuentesDelPaso = [
        ...(paso.fuentes ?? []),
        ...(gestionExterna ? [gestionExterna.fuente] : []),
    ].filter(
        (fuente, index, fuentes) =>
            fuentes.findIndex((item) => item.url === fuente.url) === index,
    );

    const submitUpload = (event: React.FormEvent) => {
        event.preventDefault();
        uploadForm.post(`/certificaciones/pasos/${paso.id}/documentos`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setShowUpload(false);
                uploadForm.reset();
            },
        });
    };

    const setState = (estado: PasoEstado) =>
        router.patch(
            `/certificaciones/pasos/${paso.id}`,
            { estado },
            {
                preserveScroll: true,
                onError: (errors) =>
                    toast.error(Object.values(errors).join(' ')),
            },
        );

    const remove = (documento: Documento) => {
        confirmar(
            `¿Eliminar “${documento.nombre_original}” de esta certificación?`,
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

    return (
        <article
            id={`paso-${paso.id}`}
            className="scroll-mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition-colors"
        >
            <button
                type="button"
                aria-expanded={open}
                onClick={() => setOpen((value) => !value)}
                className="flex min-h-12 w-full cursor-pointer items-start gap-4 p-5 text-left transition-colors hover:bg-slate-50 sm:p-6"
            >
                <span
                    className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-black ${
                        paso.estado === 'organizado'
                            ? 'border border-emerald-300 bg-emerald-50 text-emerald-800'
                            : 'border border-slate-200 bg-slate-100 text-slate-700'
                    }`}
                >
                    {paso.estado === 'organizado' ? (
                        <Check className="h-5 w-5" />
                    ) : (
                        paso.orden
                    )}
                </span>
                <span className="min-w-0 flex-1">
                    <span className="flex flex-wrap items-center gap-2">
                        <span className="text-base font-bold text-slate-900">
                            {paso.nombre}
                        </span>
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold tracking-wide uppercase ${
                                paso.estado === 'organizado'
                                    ? 'border border-emerald-200 bg-emerald-50 text-emerald-800'
                                    : 'border border-amber-200 bg-amber-50 text-amber-800'
                            }`}
                        >
                            {paso.estado === 'organizado' ? (
                                <>
                                    <Check className="h-3 w-3" />
                                    Evidencia organizada
                                </>
                            ) : (
                                <>
                                    <Clock className="h-3 w-3" />
                                    {paso.estado === 'en_proceso'
                                        ? 'En proceso'
                                        : 'Por organizar'}
                                </>
                            )}
                        </span>
                    </span>
                    <span className="mt-1.5 block text-xs leading-relaxed font-medium text-slate-600">
                        {paso.descripcion}
                    </span>
                </span>
                <ChevronDown
                    className={`mt-1 h-5 w-5 shrink-0 text-slate-400 transition-transform ${
                        open ? 'rotate-180 text-emerald-700' : ''
                    }`}
                />
            </button>

            {open && (
                <div className="space-y-4 border-t border-slate-200 bg-white px-5 pt-4 pb-5 sm:px-6 sm:pb-6">
                    {/* Lista de documentos esperados */}
                    <div className="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p className="text-xs font-bold tracking-wider text-slate-900 uppercase">
                            Archivos sugeridos para este paso
                        </p>
                        <ul className="mt-2.5 space-y-2 text-xs font-medium text-slate-600">
                            {paso.documentos_esperados.map((item) => {
                                const saved = paso.documentos.some(
                                    (documento) =>
                                        documento.tipo_documento_codigo ===
                                        item.codigo,
                                );
                                return (
                                    <li
                                        key={item.codigo}
                                        className="flex items-center gap-2.5"
                                    >
                                        <span
                                            className={`h-2.5 w-2.5 shrink-0 rounded-full ${
                                                saved
                                                    ? 'bg-emerald-600'
                                                    : 'bg-slate-300'
                                            }`}
                                        />
                                        <span
                                            className={
                                                saved
                                                    ? 'font-bold text-emerald-800'
                                                    : ''
                                            }
                                        >
                                            {humanize(item.nombre)}
                                        </span>
                                    </li>
                                );
                            })}
                        </ul>
                        {paso.documentos_esperados.length === 0 && (
                            <p className="mt-2 text-xs font-medium text-slate-600">
                                Guarda la evidencia o registro que la entidad
                                certificadora te solicite para este alcance.
                            </p>
                        )}
                    </div>

                    <button
                        type="button"
                        onClick={() => setDetailsOpen(true)}
                        className="inline-flex min-h-11 w-full cursor-pointer items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 text-left text-xs font-bold text-emerald-900 transition-colors hover:border-emerald-300 hover:bg-emerald-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"
                    >
                        <span className="inline-flex items-center gap-2">
                            <Info className="h-4 w-4 shrink-0" />
                            Ver detalles y fuentes oficiales
                        </span>
                        <ChevronRight className="h-4 w-4 shrink-0" />
                    </button>

                    <Dialog open={detailsOpen} onOpenChange={setDetailsOpen}>
                        <DialogContent className="flex max-h-[calc(100dvh-1.5rem)] max-w-3xl flex-col gap-0 overflow-hidden rounded-3xl border-slate-200 bg-white p-0 shadow-2xl sm:max-w-3xl">
                            <DialogHeader className="border-b border-slate-100 bg-white px-5 py-5 pr-14 text-left sm:px-7 sm:py-6">
                                <p className="inline-flex w-fit items-center rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold tracking-wider text-emerald-800 uppercase">
                                    Requisito {paso.orden}
                                </p>
                                <DialogTitle className="text-xl font-black tracking-tight text-slate-900">
                                    {paso.nombre}
                                </DialogTitle>
                                <DialogDescription className="text-xs leading-relaxed font-medium text-slate-600">
                                    {paso.descripcion}
                                </DialogDescription>
                            </DialogHeader>

                            <div className="min-h-0 flex-1 space-y-4 overflow-y-auto bg-slate-50/70 px-5 py-5 sm:px-7 sm:py-6">
                                <section className="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4 sm:p-5">
                                    <div className="flex items-start gap-3">
                                        <span className="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-white text-emerald-700 shadow-sm">
                                            <Info className="h-4 w-4" />
                                        </span>
                                        <div>
                                            <h3 className="text-sm font-bold text-slate-900">
                                                Guía para completar este
                                                requisito
                                            </h3>
                                            <p className="mt-1.5 text-xs leading-relaxed font-medium text-slate-700 sm:text-sm">
                                                {guiaPorCertificacion(
                                                    paso.codigo,
                                                )}
                                            </p>
                                        </div>
                                    </div>
                                </section>

                                {gestionExterna && (
                                    <section
                                        className={`rounded-2xl border p-4 sm:p-5 ${
                                            gestionExterna.tipo === 'sin_pago'
                                                ? 'border-emerald-200 bg-emerald-50'
                                                : 'border-amber-200 bg-amber-50'
                                        }`}
                                    >
                                        <p className="text-sm font-bold text-slate-900">
                                            {gestionExterna.titulo}
                                        </p>
                                        <p className="mt-1.5 text-xs leading-relaxed font-medium text-slate-700 sm:text-sm">
                                            {gestionExterna.descripcion}
                                        </p>
                                        <p className="mt-3 text-xs leading-relaxed font-bold text-slate-800 sm:text-sm">
                                            {gestionExterna.accion}
                                        </p>
                                    </section>
                                )}

                                <div className="grid gap-3 sm:grid-cols-2">
                                    <section className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                                        <h3 className="text-[11px] font-bold tracking-wider text-slate-900 uppercase">
                                            Evidencia que debes preparar
                                        </h3>
                                        {paso.documentos_esperados.length >
                                        0 ? (
                                            <ul className="mt-2.5 space-y-2">
                                                {paso.documentos_esperados.map(
                                                    (item) => (
                                                        <li
                                                            key={item.codigo}
                                                            className="flex items-start gap-2 text-xs font-medium text-slate-700"
                                                        >
                                                            <Check className="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-700" />
                                                            <span>
                                                                {humanize(
                                                                    item.nombre,
                                                                )}
                                                                {item.codigo.includes(
                                                                    '_si_aplica',
                                                                ) && (
                                                                    <span className="ml-1 text-[11px] font-bold text-slate-500">
                                                                        (si
                                                                        corresponde)
                                                                    </span>
                                                                )}
                                                            </span>
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        ) : (
                                            <p className="mt-2 text-xs leading-relaxed font-medium text-slate-600">
                                                Adjunta la evidencia que te
                                                solicite la certificadora para
                                                el alcance que registraste.
                                            </p>
                                        )}
                                    </section>

                                    <section className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                                        <h3 className="text-[11px] font-bold tracking-wider text-slate-900 uppercase">
                                            Revisión antes de avanzar
                                        </h3>
                                        <p className="mt-2 text-xs leading-relaxed font-medium text-slate-700">
                                            {paso.documentos_esperados
                                                .length === 0
                                                ? 'Conserva una copia legible, vigente y vinculada a este requisito.'
                                                : allExpected
                                                  ? 'Ya cargaste todos los tipos de evidencia sugeridos. Revísalos antes de presentarlos.'
                                                  : `Has cargado ${uploadedExpected} de ${paso.documentos_esperados.length} tipos de evidencia sugeridos.`}
                                        </p>
                                        <p className="mt-2.5 border-t border-slate-200 pt-2.5 text-[11px] leading-relaxed font-medium text-slate-500">
                                            Organizar evidencia no equivale a
                                            una aprobación: la validación
                                            oficial la realiza la entidad
                                            certificadora.
                                        </p>
                                    </section>
                                </div>

                                <section className="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                                    <h3 className="text-sm font-bold text-slate-900">
                                        Fuentes oficiales de este requisito
                                    </h3>
                                    <p className="mt-1 text-xs leading-relaxed font-medium text-slate-600 sm:text-sm">
                                        Consulta estas referencias antes de
                                        tomar una decisión técnica o contratar
                                        una certificadora. Se abrirán en otra
                                        pestaña.
                                    </p>
                                    <ul className="mt-3 space-y-2">
                                        {fuentesDelPaso.map((fuente) => (
                                            <li key={fuente.url}>
                                                <a
                                                    href={fuente.url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="group inline-flex min-h-11 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs font-bold text-emerald-800 transition-colors hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"
                                                >
                                                    {fuente.titulo}
                                                    <ChevronRight className="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" />
                                                </a>
                                            </li>
                                        ))}
                                    </ul>
                                </section>
                            </div>

                            <DialogFooter className="border-t border-slate-200 bg-white px-5 py-4 sm:px-7 sm:py-5">
                                <p className="hidden text-xs font-medium text-slate-500 sm:block">
                                    Puedes cerrar esta ventana cuando termines.
                                </p>
                                <DialogClose asChild>
                                    <button
                                        type="button"
                                        className="min-h-11 cursor-pointer rounded-xl bg-emerald-700 px-5 text-xs font-bold text-white shadow-sm transition-colors hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"
                                    >
                                        Entendido, volver al requisito
                                    </button>
                                </DialogClose>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>

                    {/* Botones de acción táctiles min-h-12 */}
                    <div className="flex flex-col gap-3 sm:flex-row">
                        <button
                            type="button"
                            onClick={() => setShowUpload((value) => !value)}
                            className="inline-flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 text-sm font-bold text-white shadow-xs transition-colors hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                        >
                            <Upload className="h-4 w-4" />
                            {showUpload ? 'Cancelar subida' : 'Subir archivo'}
                        </button>
                        <button
                            type="button"
                            onClick={() =>
                                setState(
                                    paso.estado === 'organizado'
                                        ? 'por_organizar'
                                        : 'organizado',
                                )
                            }
                            className="inline-flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 text-sm font-bold text-slate-700 shadow-xs transition-colors hover:border-slate-400 hover:bg-slate-50"
                        >
                            {paso.estado === 'organizado' ? (
                                <>
                                    <FolderCheck className="h-4 w-4 text-amber-600" />
                                    Marcar como pendiente
                                </>
                            ) : (
                                <>
                                    <Check className="h-4 w-4 text-emerald-700" />
                                    Marcar evidencia organizada
                                </>
                            )}
                        </button>
                    </div>

                    {/* Formulario de subida de archivo */}
                    {showUpload && (
                        <form
                            onSubmit={submitUpload}
                            className="grid gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2 sm:p-5"
                        >
                            <div className="sm:col-span-2">
                                <label className="block text-xs font-bold tracking-wider text-slate-900 uppercase">
                                    Archivo adjunto *
                                </label>
                                <div className="mt-1.5 rounded-xl border-2 border-dashed border-slate-300 bg-white p-4 transition-colors hover:bg-slate-50">
                                    <input
                                        required
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv,.txt,.json,.geojson,.kml,.kmz"
                                        onChange={(event) =>
                                            uploadForm.setData(
                                                'archivo',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                        className="block w-full text-xs font-medium text-slate-900 file:mr-3 file:min-h-10 file:cursor-pointer file:rounded-lg file:border-0 file:bg-emerald-700 file:px-3.5 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-emerald-800"
                                    />
                                    <p className="mt-2 text-[11px] font-medium text-slate-500">
                                        Formatos admitidos: PDF, imágenes, hojas
                                        de cálculo o mapas (KML/KMZ). Máximo 15
                                        MB.
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label className="block text-xs font-bold tracking-wider text-slate-900 uppercase">
                                    Tipo de evidencia
                                </label>
                                <select
                                    value={
                                        uploadForm.data.tipo_documento_codigo
                                    }
                                    onChange={(event) =>
                                        uploadForm.setData(
                                            'tipo_documento_codigo',
                                            event.target.value,
                                        )
                                    }
                                    className="mt-1.5 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-xs font-medium text-slate-900 outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                >
                                    {paso.documentos_esperados.map((item) => (
                                        <option
                                            key={item.codigo}
                                            value={item.codigo}
                                        >
                                            {humanize(item.nombre)}
                                        </option>
                                    ))}
                                    <option value="otro">
                                        Otro archivo relacionado
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-bold tracking-wider text-slate-900 uppercase">
                                    Título descriptivo (opcional)
                                </label>
                                <input
                                    value={uploadForm.data.titulo}
                                    onChange={(event) =>
                                        uploadForm.setData(
                                            'titulo',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Ej. Registro de calibración 2026"
                                    className="mt-1.5 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-xs font-medium text-slate-900 outline-none placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold tracking-wider text-slate-900 uppercase">
                                    Fecha del documento
                                </label>
                                <input
                                    type="date"
                                    value={uploadForm.data.fecha_documento}
                                    onChange={(event) =>
                                        uploadForm.setData(
                                            'fecha_documento',
                                            event.target.value,
                                        )
                                    }
                                    className="mt-1.5 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-xs font-medium text-slate-900 outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold tracking-wider text-slate-900 uppercase">
                                    Fecha de vencimiento (si aplica)
                                </label>
                                <input
                                    type="date"
                                    value={uploadForm.data.fecha_vencimiento}
                                    disabled={uploadForm.data.sin_vencimiento}
                                    onChange={(event) =>
                                        uploadForm.setData(
                                            'fecha_vencimiento',
                                            event.target.value,
                                        )
                                    }
                                    className="mt-1.5 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3.5 text-xs font-medium text-slate-900 outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600"
                                />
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
                            {Object.values(uploadForm.errors).map((error) => (
                                <p
                                    key={error}
                                    role="alert"
                                    className="text-sm text-red-800"
                                >
                                    {error}
                                </p>
                            ))}
                            {uploadForm.errors.archivo && (
                                <p className="text-xs font-bold text-red-600 sm:col-span-2">
                                    {uploadForm.errors.archivo}
                                </p>
                            )}

                            <button
                                type="submit"
                                disabled={uploadForm.processing}
                                className="min-h-12 w-full cursor-pointer rounded-xl bg-amber-600 px-5 text-sm font-bold text-white shadow-xs transition-colors hover:bg-amber-700 disabled:opacity-60 sm:col-span-2"
                            >
                                Guardar archivo privado en el expediente
                            </button>
                        </form>
                    )}

                    {/* Documentos guardados */}
                    {paso.documentos.length > 0 && (
                        <div className="mt-4 space-y-2">
                            <p className="text-xs font-bold tracking-wider text-slate-900 uppercase">
                                Archivos guardados en este paso (
                                {paso.documentos.length})
                            </p>
                            <div className="space-y-2">
                                {paso.documentos.map((documento) => (
                                    <div
                                        key={documento.id}
                                        className="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs"
                                    >
                                        <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                            <FileUp className="h-5 w-5" />
                                        </div>
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-xs font-bold text-slate-900">
                                                {documento.titulo ||
                                                    documento.nombre_original}
                                            </p>
                                            <p className="truncate text-[11px] font-medium text-slate-500">
                                                {documento.nombre_original}
                                            </p>
                                        </div>
                                        <a
                                            href={`/certificaciones/documentos/${documento.id}/descargar`}
                                            className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-100"
                                            aria-label={`Descargar ${documento.nombre_original}`}
                                        >
                                            <Download className="h-4 w-4" />
                                        </a>
                                        <button
                                            type="button"
                                            onClick={() => remove(documento)}
                                            className="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-700 transition-colors hover:bg-red-100"
                                            aria-label={`Eliminar ${documento.nombre_original}`}
                                        >
                                            <Trash2 className="h-4 w-4" />
                                        </button>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {paso.estado === 'organizado' && !allExpected && (
                        <div className="mt-4 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed font-medium text-amber-900">
                            <CircleAlert className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                            <span>
                                Marcaste este paso como organizado, pero aún
                                faltan tipos de evidencia de la lista sugerida.
                                Revísalo antes de la auditoría externa.
                            </span>
                        </div>
                    )}
                </div>
            )}
            {dialogo}
        </article>
    );
}

export default function CertificacionShow({
    certificacion,
}: {
    certificacion: Certificacion;
}) {
    const total = certificacion.pasos.length;
    const organized = certificacion.pasos.filter(
        (paso) => paso.estado === 'organizado',
    ).length;
    const progress = total === 0 ? 0 : Math.round((organized / total) * 100);

    return (
        <>
            <Head title={`${certificacion.nombre} | AgroRuta`} />
            <div className="bg-slate-50 px-4 pt-4 sm:px-8">
                <Link
                    className="inline-flex min-h-11 items-center rounded-lg border border-emerald-300 bg-white px-4 font-semibold text-emerald-800"
                    href={solicitarAyuda({
                        query: { certificacion_id: certificacion.id },
                    })}
                >
                    Necesito ayuda con esta certificación
                </Link>
            </div>
            <main className="min-h-screen bg-slate-50 px-4 py-6 pb-28 text-slate-900 sm:px-8 sm:py-8">
                <div className="mx-auto max-w-4xl space-y-6">
                    {/* Link Volver */}
                    <Link
                        href="/mis-rutas"
                        className="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-emerald-700 transition-colors hover:text-emerald-800"
                    >
                        <ArrowLeft className="h-4 w-4" />
                        Volver a mis rutas
                    </Link>

                    {/* Cabecera Principal */}
                    <header className="rounded-2xl border border-emerald-900/20 bg-emerald-800 p-6 text-white shadow-sm sm:p-8">
                        <div className="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p className="text-xs font-bold tracking-wider text-emerald-200 uppercase">
                                    {certificacion.organizacion.nombre} ·{' '}
                                    {humanize(certificacion.organizacion.tipo)}
                                </p>
                                <h1 className="mt-1 text-2xl font-black text-white sm:text-3xl">
                                    {certificacion.nombre}
                                </h1>
                                <p className="mt-2 max-w-2xl text-xs leading-relaxed font-medium text-emerald-100">
                                    {certificacion.predio
                                        ? `${certificacion.predio.nombre_unidad} · ${certificacion.predio.cultivo} ${certificacion.predio.variedad}`
                                        : 'Alcance de predio por completar'}
                                    {certificacion.exigida_por_comprador
                                        ? ' · Exigida por comprador'
                                        : ''}
                                </p>
                            </div>
                            <span className="inline-flex w-fit items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 text-xs font-bold tracking-wide text-white uppercase backdrop-blur-sm">
                                <FileCheck2 className="h-4 w-4 text-amber-300" />
                                {(
                                    {
                                        en_preparacion: 'En preparación',
                                        listo_para_auditoria:
                                            'Lista para auditoría',
                                        en_auditoria: 'En auditoría',
                                        con_observaciones: 'Con observaciones',
                                        certificado: 'Certificada',
                                        vencido: 'Vencida',
                                    } as Record<string, string>
                                )[certificacion.estado] ??
                                    humanize(certificacion.estado)}
                            </span>
                        </div>

                        {/* Barra de progreso de evidencia */}
                        <div className="mt-7 max-w-xl">
                            <div className="flex items-center justify-between text-xs font-bold text-white">
                                <span>Evidencia organizada</span>
                                <span>
                                    {organized} de {total} pasos ({progress}%)
                                </span>
                            </div>
                            <div className="mt-2 h-3 overflow-hidden rounded-full bg-white/20">
                                <div
                                    className="h-full rounded-full bg-amber-400 transition-all"
                                    style={{ width: `${progress}%` }}
                                />
                            </div>
                        </div>
                    </header>
                    <details className="rounded-xl border bg-white p-4">
                        <summary className="min-h-11 cursor-pointer py-2 font-semibold text-emerald-800">
                            Subir varios archivos
                        </summary>
                        <CargaRapida
                            certificacion={certificacion.id}
                            pasos={certificacion.pasos}
                        />
                    </details>
                    <details className="rounded-xl border bg-white p-4">
                        <summary className="min-h-11 cursor-pointer py-2 text-sm font-semibold text-slate-600">
                            Vigencia, certificado y requisitos que no aplican
                        </summary>
                        <div className="space-y-4 pt-3">
                            <VigenciaCertificacion
                                certificacion={certificacion}
                            />
                            {certificacion.pasos.map((paso) => (
                                <AplicabilidadDocumental
                                    key={paso.id}
                                    paso={paso}
                                />
                            ))}
                        </div>
                    </details>

                    {/* Alerta / Nota Legal */}
                    <section className="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-900 shadow-xs">
                        <ShieldCheck className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                        <p className="text-xs leading-relaxed font-medium">
                            Los pasos y archivos son una guía de
                            autoorganización documental. No acreditan
                            cumplimiento oficial ni sustituyen la auditoría
                            presencial, la resolución o la aceptación de la
                            entidad certificadora correspondiente.
                        </p>
                    </section>

                    {/* Lista de pasos del Roadmap */}
                    <section className="space-y-4">
                        <div>
                            <h2 className="text-xl font-black text-slate-900">
                                Tu ruta de certificación
                            </h2>
                            <p className="mt-1 text-xs font-medium text-slate-600">
                                Carga evidencia en cada paso y márcalo como
                                organizado cuando esté listo para ser presentado
                                en la auditoría.
                            </p>
                        </div>
                        <div className="space-y-3">
                            {certificacion.pasos.map((paso) => (
                                <PasoCard
                                    key={paso.id}
                                    paso={paso}
                                    inicial={
                                        paso.id ===
                                        certificacion.pasos.find(
                                            (p) => p.estado !== 'organizado',
                                        )?.id
                                    }
                                />
                            ))}
                        </div>
                    </section>

                    {/* Fuentes oficiales si existen */}
                    {certificacion.alcance?.fuentes &&
                        certificacion.alcance.fuentes.length > 0 && (
                            <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                                <p className="text-xs font-bold tracking-wider text-slate-900 uppercase">
                                    Fuente oficial de consulta
                                </p>
                                <div className="mt-2 space-y-2">
                                    {certificacion.alcance.fuentes.map(
                                        (source) => (
                                            <a
                                                key={source.url}
                                                href={source.url}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="block text-xs font-bold text-emerald-700 underline underline-offset-2 hover:text-emerald-800"
                                            >
                                                {source.titulo}
                                            </a>
                                        ),
                                    )}
                                </div>
                            </section>
                        )}

                    {/* Nota de privacidad */}
                    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div className="flex items-center gap-2 text-xs font-bold tracking-wider text-slate-900 uppercase">
                            <LockKeyhole className="h-4 w-4 text-emerald-700" />
                            <span>Tus archivos están protegidos</span>
                        </div>
                        <p className="mt-1.5 text-xs leading-relaxed font-medium text-slate-600">
                            Los originales se descargan con autorización. Los
                            metadatos solo se comparten con los permisos que el
                            productor otorga a su organización o asesor.
                        </p>
                    </section>
                </div>
            </main>
        </>
    );
}
