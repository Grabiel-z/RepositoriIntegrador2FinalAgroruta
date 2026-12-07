import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Download, FileText, Upload, X, Search } from 'lucide-react';
import {
    Field,
    inputClass,
    buttonClass,
    secondaryClass,
} from '@/components/gestion';
import { formatosArchivo } from '@/components/selector-adjuntos';
import type { RutaResumen } from '@/components/ruta-card';
type Destino = {
    tipo: 'requisito' | 'certificacion';
    id: number;
    ruta_id: string;
    predio_id: number | null;
    nombre: string;
    etiqueta: string;
    tipos: { codigo: string; nombre: string }[];
};
type OrganizationState = 'sin_archivos' | 'en_proceso' | 'documentos_guardados';

interface Documento {
    id: number;
    referencia: string;
    origen: string;
    predio_id: number | null;
    ruta_id: string;
    cultivo: string | null;
    ruta_nombre: string;
    url_descarga: string;
    url_paso: string;
    titulo: string | null;
    nombre_original: string;
    tipo_documento_codigo: string | null;
    mime_type: string;
    tamano_bytes: number;
    fecha_documento: string | null;
    fecha_vencimiento: string | null;
    estado_vencimiento: 'vencido' | 'proximo' | 'vigente' | 'sin_fecha';
    created_at: string | null;
    predio_nombre: string | null;
    requisito: {
        id: number | null;
        nombre: string | null;
        etapa: { orden: number; nombre: string };
        organizacion_documental: {
            estado: OrganizationState;
            etiqueta: string;
            total_documentos: number;
            documentos_relacionados: number;
            total_lista: number;
            mensaje: string;
        } | null;
    };
}

interface Props {
    documentos: Documento[];
    rutas: RutaResumen[];
    destinos: Destino[];
    seleccion: {
        ruta?: string;
        predio_id?: string;
        subir?: string;
        paso_id?: string;
    };
    filters: {
        etapa: number | null;
        tipo: string | null;
        vencimiento: 'todos' | 'proximos_30_dias' | 'vencidos' | 'sin_fecha';
    };
    filter_options: {
        etapas: { orden: number; nombre: string }[];
        tipos: { codigo: string; nombre: string }[];
    };
    resumen: {
        total_documentos: number;
        checklist_organizado: number;
        checklist_total: number;
        bytes_usados: number;
        proximos_30_dias: number;
        vencidos: number;
        limite_documentos: number;
        limite_bytes: number;
        eliminacion_automatica: boolean;
    };
    checklists: Array<{
        requisito: {
            id: number;
            nombre: string;
            etapa: { orden: number; nombre: string };
        };
        organizacion_documental: Documento['requisito']['organizacion_documental'];
        items: Array<{
            codigo: string;
            nombre: string;
            detalle: string | null;
            nivel: 'principal' | 'condicional';
            organizado: boolean;
            cantidad_archivos: number;
        }>;
    }>;
    alertas_vencimiento: Array<{
        id: number;
        nombre: string;
        fecha_vencimiento: string | null;
        estado_vencimiento: 'vencido' | 'proximo';
        requisito_id: number | null;
        url?: string;
    }>;
}

function bytes(n: number) {
    return n < 1024 * 1024
        ? `${Math.round(n / 1024)} KB`
        : `${(n / 1024 / 1024).toFixed(1)} MB`;
}
export default function Archivos({
    documentos,
    rutas = [],
    destinos = [],
    seleccion = {},
    filters,
    filter_options,
    resumen,
    checklists,
    alertas_vencimiento,
}: Props) {
    const [subir, setSubir] = useState(seleccion.subir === '1');
    const [q, setQ] = useState('');
    const [ruta, setRuta] = useState(seleccion.ruta ?? '');
    const [tipo, setTipo] = useState(filters.tipo ?? '');
    const [etapa, setEtapa] = useState(String(filters.etapa ?? ''));
    const [vencimiento, setVencimiento] = useState(filters.vencimiento);
    const primera =
        seleccion.ruta ??
        destinos.find(
            (d) =>
                !seleccion.predio_id ||
                String(d.predio_id) === String(seleccion.predio_id),
        )?.ruta_id ??
        '';
    const [destinoRuta, setDestinoRuta] = useState(primera);
    const inicial = destinos.find(
        (d) =>
            d.ruta_id === primera && String(d.id) === String(seleccion.paso_id),
    );
    const carga = useForm({
        tipo: inicial?.tipo ?? 'requisito',
        paso_id: inicial ? String(inicial.id) : '',
        archivos: [] as File[],
        titulo: '',
        tipo_documento_codigo: '',
        fecha_documento: '',
        fecha_vencimiento: '',
        sin_vencimiento: false,
        operacion: crypto.randomUUID(),
    });
    const paso = destinos.find(
        (d) =>
            String(d.id) === carga.data.paso_id && d.tipo === carga.data.tipo,
    );
    const visibles = documentos.filter((d) =>
        `${d.nombre_original} ${d.titulo ?? ''} ${d.cultivo ?? ''} ${d.ruta_nombre}`
            .toLowerCase()
            .includes(q.toLowerCase()),
    );
    function filtrar() {
        router.get(
            '/mis-archivos',
            {
                ...(ruta ? { ruta } : {}),
                ...(seleccion.predio_id && !ruta
                    ? { predio_id: seleccion.predio_id }
                    : {}),
                ...(tipo ? { tipo } : {}),
                ...(etapa ? { etapa } : {}),
                vencimiento,
            },
            { preserveState: true, preserveScroll: true },
        );
    }
    return (
        <>
            <Head title="Archivos" />
            <main className="mx-auto max-w-5xl space-y-6 px-4 py-6 sm:p-8">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold sm:text-3xl">
                            Mis archivos
                        </h1>
                        <p className="mt-2 text-sm text-slate-600">
                            Evidencias de tus rutas y adjuntos de soporte, en un
                            solo lugar.
                        </p>
                    </div>
                    <button
                        className={`${buttonClass} gap-2`}
                        onClick={() => setSubir(!subir)}
                    >
                        <Upload className="size-4" />
                        {subir ? 'Cerrar carga' : 'Subir archivos'}
                    </button>
                </header>
                {subir && (
                    <section className="space-y-4 rounded-2xl border border-emerald-200 bg-white p-5">
                        <h2 className="text-lg font-bold">
                            ¿Dónde guardarás tus archivos?
                        </h2>
                        {!destinos.length ? (
                            <p className="text-sm text-slate-600">
                                Primero{' '}
                                <Link
                                    className="font-semibold text-emerald-800 underline"
                                    href="/mis-rutas"
                                >
                                    crea una ruta con pasos disponibles
                                </Link>
                                . Para pedir ayuda puedes{' '}
                                <Link
                                    className="font-semibold text-emerald-800 underline"
                                    href="/ayuda/solicitudes/crear"
                                >
                                    adjuntar directamente en soporte
                                </Link>
                                .
                            </p>
                        ) : (
                            <form
                                className="space-y-4"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    carga.post('/mis-archivos', {
                                        preserveScroll: true,
                                        onSuccess: () => {
                                            carga.reset('archivos');
                                            carga.setData(
                                                'operacion',
                                                crypto.randomUUID(),
                                            );
                                        },
                                    });
                                }}
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Ruta">
                                        <select
                                            className={inputClass}
                                            value={destinoRuta}
                                            onChange={(e) => {
                                                setDestinoRuta(e.target.value);
                                                carga.setData((d) => ({
                                                    ...d,
                                                    paso_id: '',
                                                    tipo_documento_codigo: '',
                                                }));
                                            }}
                                        >
                                            <option value="">
                                                Elige una ruta
                                            </option>
                                            {rutas
                                                .filter((r) =>
                                                    destinos.some(
                                                        (d) =>
                                                            d.ruta_id ===
                                                            `${r.tipo}:${r.id}`,
                                                    ),
                                                )
                                                .map((r) => (
                                                    <option
                                                        key={`${r.tipo}:${r.id}`}
                                                        value={`${r.tipo}:${r.id}`}
                                                    >
                                                        {[
                                                            r.cultivo,
                                                            r.variedad,
                                                            r.campana,
                                                            r.nombre,
                                                        ]
                                                            .filter(Boolean)
                                                            .join(' · ')}
                                                    </option>
                                                ))}
                                        </select>
                                    </Field>
                                    <Field label="Paso">
                                        <select
                                            className={inputClass}
                                            required
                                            value={
                                                paso
                                                    ? `${paso.tipo}:${paso.id}`
                                                    : ''
                                            }
                                            onChange={(e) => {
                                                const d = destinos.find(
                                                    (d) =>
                                                        `${d.tipo}:${d.id}` ===
                                                        e.target.value,
                                                );
                                                carga.setData((v) => ({
                                                    ...v,
                                                    paso_id: d
                                                        ? String(d.id)
                                                        : '',
                                                    tipo:
                                                        d?.tipo ?? 'requisito',
                                                    tipo_documento_codigo:
                                                        d?.tipos.length === 1
                                                            ? d.tipos[0].codigo
                                                            : '',
                                                }));
                                            }}
                                        >
                                            <option value="">
                                                Elige el paso
                                            </option>
                                            {destinos
                                                .filter(
                                                    (d) =>
                                                        d.ruta_id ===
                                                        destinoRuta,
                                                )
                                                .map((d) => (
                                                    <option
                                                        key={`${d.tipo}:${d.id}`}
                                                        value={`${d.tipo}:${d.id}`}
                                                    >
                                                        {d.nombre}
                                                    </option>
                                                ))}
                                        </select>
                                    </Field>
                                </div>
                                {paso && (
                                    <p className="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-950">
                                        <strong>Destino:</strong>{' '}
                                        {paso.etiqueta}. Cambiar de pantalla no
                                        trasladará estos documentos a otra ruta.
                                    </p>
                                )}
                                <label className="block rounded-xl border border-dashed border-slate-200 p-4">
                                    <span className="mb-2 block text-sm font-semibold">
                                        Seleccionar archivos (hasta 20, máximo
                                        15 MB cada uno)
                                    </span>
                                    <input
                                        aria-label="Archivos de evidencia"
                                        key={carga.data.operacion}
                                        type="file"
                                        multiple
                                        accept={formatosArchivo}
                                        className="block w-full min-w-0 text-sm"
                                        onChange={(e) =>
                                            carga.setData(
                                                'archivos',
                                                Array.from(
                                                    e.target.files ?? [],
                                                ),
                                            )
                                        }
                                    />
                                </label>
                                {carga.data.archivos.map((f, i) => (
                                    <div
                                        key={`${f.name}:${i}`}
                                        className="flex items-center gap-2 rounded-lg bg-slate-50 px-3"
                                    >
                                        <span className="min-w-0 flex-1 text-sm break-words">
                                            {f.name} · {bytes(f.size)}
                                        </span>
                                        <button
                                            type="button"
                                            aria-label={`Excluir ${f.name}`}
                                            className="inline-flex size-11 items-center justify-center"
                                            onClick={() =>
                                                carga.setData(
                                                    'archivos',
                                                    carga.data.archivos.filter(
                                                        (_, j) => j !== i,
                                                    ),
                                                )
                                            }
                                        >
                                            <X className="size-4" />
                                        </button>
                                    </div>
                                ))}
                                <Field label="Tipo de documento">
                                    <select
                                        className={inputClass}
                                        value={carga.data.tipo_documento_codigo}
                                        onChange={(e) =>
                                            carga.setData(
                                                'tipo_documento_codigo',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="">
                                            Otro archivo relacionado
                                        </option>
                                        {paso?.tipos.map((t) => (
                                            <option
                                                key={t.codigo}
                                                value={t.codigo}
                                            >
                                                {t.nombre}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <details>
                                    <summary className="min-h-11 cursor-pointer py-3 text-sm font-semibold text-emerald-800">
                                        Título y fechas (opcional)
                                    </summary>
                                    <div className="grid gap-4 pt-2 sm:grid-cols-2">
                                        <Field label="Título">
                                            <input
                                                className={inputClass}
                                                maxLength={100}
                                                value={carga.data.titulo}
                                                onChange={(e) =>
                                                    carga.setData(
                                                        'titulo',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field label="Fecha del documento">
                                            <input
                                                className={inputClass}
                                                type="date"
                                                value={
                                                    carga.data.fecha_documento
                                                }
                                                onChange={(e) =>
                                                    carga.setData(
                                                        'fecha_documento',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field label="Vencimiento">
                                            <input
                                                className={inputClass}
                                                type="date"
                                                disabled={
                                                    carga.data.sin_vencimiento
                                                }
                                                min={
                                                    carga.data
                                                        .fecha_documento ||
                                                    undefined
                                                }
                                                value={
                                                    carga.data.fecha_vencimiento
                                                }
                                                onChange={(e) =>
                                                    carga.setData(
                                                        'fecha_vencimiento',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <label className="flex min-h-11 items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={
                                                    carga.data.sin_vencimiento
                                                }
                                                onChange={(e) =>
                                                    carga.setData((d) => ({
                                                        ...d,
                                                        sin_vencimiento:
                                                            e.target.checked,
                                                        fecha_vencimiento: e
                                                            .target.checked
                                                            ? ''
                                                            : d.fecha_vencimiento,
                                                    }))
                                                }
                                            />
                                            No tiene vencimiento
                                        </label>
                                    </div>
                                    <p className="mt-3 text-xs text-slate-500">
                                        Estos datos se aplican a todos los
                                        archivos seleccionados.
                                    </p>
                                </details>
                                {Object.entries(carga.errors).map(([k, v]) => (
                                    <p
                                        role="alert"
                                        className="text-sm text-red-700"
                                        key={k}
                                    >
                                        {v}
                                    </p>
                                ))}
                                {carga.progress && (
                                    <p role="status" className="text-sm">
                                        Subiendo archivos:{' '}
                                        {carga.progress.percentage}%
                                    </p>
                                )}
                                <button
                                    className={buttonClass}
                                    disabled={
                                        carga.processing ||
                                        !paso ||
                                        !carga.data.archivos.length ||
                                        carga.data.archivos.length > 20
                                    }
                                >
                                    {carga.processing
                                        ? 'Guardando…'
                                        : 'Guardar archivos en este paso'}
                                </button>
                            </form>
                        )}
                    </section>
                )}
                <div className="flex flex-wrap gap-3">
                    <label className="flex min-h-11 flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3">
                        <Search className="size-4 text-slate-500" />
                        <input
                            aria-label="Buscar en mis archivos"
                            placeholder="Buscar archivo o cultivo"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            className="min-w-0 flex-1 py-2 outline-none"
                        />
                    </label>
                    <select
                        aria-label="Filtrar por ruta"
                        className={`${inputClass} sm:w-72`}
                        value={ruta}
                        onChange={(e) => {
                            setRuta(e.target.value);
                            router.get(
                                '/mis-archivos',
                                e.target.value ? { ruta: e.target.value } : {},
                                { preserveScroll: true, preserveState: true },
                            );
                        }}
                    >
                        <option value="">Todas mis rutas y soporte</option>
                        {rutas.map((r) => (
                            <option
                                key={`${r.tipo}:${r.id}`}
                                value={`${r.tipo}:${r.id}`}
                            >
                                {[r.cultivo, r.nombre]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </option>
                        ))}
                    </select>
                </div>
                <details className="rounded-xl border border-slate-200 bg-white p-4">
                    <summary className="min-h-11 cursor-pointer py-2 text-sm font-semibold text-slate-600">
                        Más filtros
                    </summary>
                    <form
                        className="grid items-end gap-3 pt-3 sm:grid-cols-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            filtrar();
                        }}
                    >
                        <Field label="Etapa">
                            <select
                                className={inputClass}
                                value={etapa}
                                onChange={(e) => setEtapa(e.target.value)}
                            >
                                <option value="">Todas</option>
                                {filter_options.etapas.map((e) => (
                                    <option key={e.orden} value={e.orden}>
                                        {e.nombre}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Tipo">
                            <select
                                className={inputClass}
                                value={tipo}
                                onChange={(e) => setTipo(e.target.value)}
                            >
                                <option value="">Todos</option>
                                {filter_options.tipos.map((t) => (
                                    <option key={t.codigo} value={t.codigo}>
                                        {t.nombre}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Vencimiento">
                            <select
                                className={inputClass}
                                value={vencimiento}
                                onChange={(e) =>
                                    setVencimiento(
                                        e.target.value as typeof vencimiento,
                                    )
                                }
                            >
                                <option value="todos">Todos</option>
                                <option value="proximos_30_dias">
                                    Próximos 30 días
                                </option>
                                <option value="vencidos">Vencidos</option>
                                <option value="sin_fecha">Sin fecha</option>
                            </select>
                        </Field>
                        <button className={secondaryClass}>
                            Aplicar filtros
                        </button>
                    </form>
                </details>
                <section className="rounded-2xl border border-slate-200 bg-white">
                    <div className="border-b p-4 text-sm font-semibold">
                        {visibles.length} archivo(s) encontrados
                    </div>
                    {visibles.length ? (
                        visibles.map((d) => (
                            <article
                                key={d.referencia}
                                className="flex flex-wrap items-start gap-3 border-b p-4 last:border-0"
                            >
                                <FileText className="mt-1 size-5 shrink-0 text-emerald-700" />
                                <div className="min-w-0 flex-1">
                                    <h2 className="text-sm font-semibold break-words">
                                        {d.titulo || d.nombre_original}
                                    </h2>
                                    <p className="mt-1 text-xs break-words text-slate-500">
                                        {[
                                            d.cultivo,
                                            d.ruta_nombre,
                                            d.requisito.nombre,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                    <p className="mt-1 text-xs text-slate-500">
                                        {bytes(d.tamano_bytes)}
                                        {d.fecha_vencimiento
                                            ? ` · Vence ${d.fecha_vencimiento}`
                                            : ''}
                                    </p>
                                    {['vencido', 'proximo'].includes(
                                        d.estado_vencimiento,
                                    ) && (
                                        <span className="mt-2 inline-block rounded bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-900">
                                            {d.estado_vencimiento === 'vencido'
                                                ? 'Vencido'
                                                : 'Vence pronto'}
                                        </span>
                                    )}
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <a
                                        href={d.url_descarga}
                                        className={`${secondaryClass} gap-2`}
                                    >
                                        <Download className="size-4" />
                                        Descargar
                                    </a>
                                    <Link
                                        href={d.url_paso}
                                        className={secondaryClass}
                                    >
                                        {d.origen === 'soporte'
                                            ? 'Ver consulta'
                                            : 'Ver paso'}
                                    </Link>
                                </div>
                            </article>
                        ))
                    ) : (
                        <div className="p-8 text-center">
                            <p className="font-semibold">
                                No hay archivos con esta selección
                            </p>
                            <p className="mt-2 text-sm text-slate-500">
                                Puedes subir evidencias o cambiar los filtros.
                            </p>
                        </div>
                    )}
                </section>
                <details className="rounded-xl border border-slate-200 bg-white p-4">
                    <summary className="min-h-11 cursor-pointer py-2 font-semibold text-slate-600">
                        Lista de evidencias y alertas
                    </summary>
                    <div className="space-y-4 pt-3">
                        {alertas_vencimiento.map((a) => (
                            <Link
                                key={`${a.url ?? a.requisito_id ?? 'doc'}-${a.id}`}
                                href={
                                    a.url ??
                                    (a.requisito_id
                                        ? `/requisitos/${a.requisito_id}`
                                        : '#')
                                }
                                className="block rounded-lg bg-amber-50 p-3 text-sm text-amber-900"
                            >
                                {a.nombre} · {a.fecha_vencimiento}
                            </Link>
                        ))}
                        {checklists.map((c) => (
                            <details
                                key={c.requisito.id}
                                className="rounded-lg border border-slate-200 p-3"
                            >
                                <summary className="cursor-pointer text-sm font-semibold">
                                    {c.requisito.nombre} ·{' '}
                                    {c.items.filter((i) => i.organizado).length}
                                    /{c.items.length}
                                </summary>
                                <ul className="my-3 space-y-2 text-sm">
                                    {c.items.map((i) => (
                                        <li key={i.codigo}>
                                            {i.organizado ? '✓' : '○'}{' '}
                                            {i.nombre}
                                            {i.nivel === 'condicional'
                                                ? ' (si aplica)'
                                                : ''}
                                            {i.detalle && (
                                                <span className="block pl-4 text-xs text-slate-500">
                                                    {i.detalle}
                                                </span>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                                <Link
                                    className="text-sm font-semibold text-emerald-800 underline"
                                    href={`/requisitos/${c.requisito.id}`}
                                >
                                    Organizar este paso
                                </Link>
                            </details>
                        ))}
                    </div>
                </details>
                <details className="rounded-xl border border-slate-200 bg-white p-4">
                    <summary className="min-h-11 cursor-pointer py-2 text-sm font-semibold text-slate-600">
                        Espacio disponible y conservación
                    </summary>
                    <p className="mt-3 text-sm text-slate-600">
                        {resumen.total_documentos} de{' '}
                        {resumen.limite_documentos || 'sin límite de'} archivos
                        · {bytes(resumen.bytes_usados)} de{' '}
                        {bytes(resumen.limite_bytes)}.{' '}
                        {resumen.eliminacion_automatica
                            ? 'Consulta la política de conservación.'
                            : 'Tus archivos no se eliminan automáticamente. Puedes administrarlos desde su paso.'}
                    </p>
                </details>
            </main>
        </>
    );
}
