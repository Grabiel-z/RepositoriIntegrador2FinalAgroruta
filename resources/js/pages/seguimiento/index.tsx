import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

type Filtros = {
    predio_id?: string;
    organizacion_id?: string;
    certificacion?: string;
    destino?: string;
    desde?: string;
    hasta?: string;
};
type Requisito = {
    id: string;
    nombre: string;
    estado: string;
    etapa: string;
    pendientes: string[];
    dias_en_estado: number | null;
    estimacion: string | null;
    riesgo_retraso: boolean;
    muestra: number;
};
type Datos = {
    generado_en: string;
    nota: string;
    promedio_dias_etapa: number | null;
    muestra_etapas: number;
    asociados: { total: number; preparados: number; porcentaje: number | null };
    predios: {
        id: number;
        nombre: string;
        productor: string;
        cultivo: string;
        avance: number | null;
        cobertura: boolean;
    }[];
    certificaciones: {
        id: number;
        nombre: string;
        preparacion: number | null;
        organizados: number;
        pasos: number;
        vigencias_sin_confirmar: number;
    }[];
    alertas: { nombre: string; nivel: string; fecha: string | null }[];
    cuellos: Requisito[];
    requisitos: Requisito[];
};
type Reporte = {
    id: string;
    estado: string;
    error: string | null;
    created_at: string;
    vence_en: string;
};
const fechaLocal = (fecha: string) =>
    new Date(
        fecha.includes('T') ? fecha : fecha.replace(' ', 'T') + 'Z',
    ).toLocaleString('es-PE', { timeZone: 'America/Lima' });
const campo =
    'min-h-11 rounded-lg border border-slate-300 bg-white p-2 text-sm';
const boton =
    'inline-flex min-h-11 items-center justify-center rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50';
const tarjeta = 'rounded-xl border border-slate-200 bg-white p-5 shadow-sm';

export default function Seguimiento({
    datos,
    filtros,
    predios,
    organizaciones,
    certificaciones,
    reportes,
}: {
    datos: Datos;
    filtros: Filtros;
    predios: { id: number; nombre_unidad: string }[];
    organizaciones: { id: number; nombre: string }[];
    certificaciones: { codigo: string; nombre: string }[];
    reportes: Reporte[];
}) {
    const [seleccion, setSeleccion] = useState<Filtros>(filtros);
    const [generando, setGenerando] = useState(false);
    const errores = usePage().props.errors;
    useEffect(() => {
        const timer = window.setInterval(() => {
            if (!document.hidden)
                router.reload({ only: ['datos', 'reportes'] });
        }, 30000);
        return () => window.clearInterval(timer);
    }, []);
    const valor = (clave: keyof Filtros, value: string) =>
        setSeleccion((anterior) => ({ ...anterior, [clave]: value }));
    const generar = () =>
        router.post('/reportes', seleccion, {
            preserveScroll: true,
            onStart: () => setGenerando(true),
            onFinish: () => setGenerando(false),
        });
    return (
        <>
            <Head title="Avances y reportes" />
            <main className="mx-auto w-full max-w-7xl space-y-6 p-4 text-slate-900 sm:p-8">
                <header className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold">
                            Avances y reportes
                        </h1>
                        <p className="mt-1 text-sm text-slate-600">
                            Preparación por predio, vigencias y documentos
                            consolidados.
                        </p>
                    </div>
                    <Link
                        className="font-semibold text-emerald-800 underline"
                        href="/certificaciones"
                    >
                        Organizar certificaciones
                    </Link>
                </header>
                <form
                    className={`${tarjeta} grid gap-4 sm:grid-cols-3`}
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get('/indicadores', seleccion, {
                            preserveState: true,
                        });
                    }}
                >
                    <label className="grid gap-1 text-sm font-semibold">
                        Predio
                        <select
                            className={campo}
                            value={seleccion.predio_id ?? ''}
                            onChange={(e) => valor('predio_id', e.target.value)}
                        >
                            <option value="">
                                Todos mis predios autorizados
                            </option>
                            {predios.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.nombre_unidad}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="grid gap-1 text-sm font-semibold">
                        Organización
                        <select
                            className={campo}
                            value={seleccion.organizacion_id ?? ''}
                            onChange={(e) =>
                                valor('organizacion_id', e.target.value)
                            }
                        >
                            <option value="">Todas las autorizadas</option>
                            {organizaciones.map((o) => (
                                <option key={o.id} value={o.id}>
                                    {o.nombre}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="grid gap-1 text-sm font-semibold">
                        Certificación
                        <select
                            className={campo}
                            value={seleccion.certificacion ?? ''}
                            onChange={(e) =>
                                valor('certificacion', e.target.value)
                            }
                        >
                            <option value="">Todas</option>
                            {certificaciones.map((c) => (
                                <option key={c.codigo} value={c.codigo}>
                                    {c.nombre}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="grid gap-1 text-sm font-semibold">
                        Actividad desde
                        <input
                            className={campo}
                            type="date"
                            value={seleccion.desde ?? ''}
                            onChange={(e) => valor('desde', e.target.value)}
                        />
                    </label>
                    <label className="grid gap-1 text-sm font-semibold">
                        Actividad hasta
                        <input
                            className={campo}
                            type="date"
                            min={seleccion.desde}
                            value={seleccion.hasta ?? ''}
                            onChange={(e) => valor('hasta', e.target.value)}
                        />
                    </label>
                    <label className="grid gap-1 text-sm font-semibold">
                        Mercado de destino
                        <select
                            className={campo}
                            value={seleccion.destino ?? ''}
                            onChange={(e) => valor('destino', e.target.value)}
                        >
                            <option value="">Todos</option>
                            <option value="US">Estados Unidos</option>
                            <option value="EU">Unión Europea</option>
                            <option value="GB">Reino Unido</option>
                        </select>
                    </label>
                    <div className="flex flex-wrap gap-3 sm:col-span-3">
                        <button className={boton}>Aplicar filtros</button>
                        <button
                            type="button"
                            className={boton}
                            disabled={generando}
                            onClick={generar}
                        >
                            {generando
                                ? 'Solicitando…'
                                : 'Generar PDF y Excel con estos filtros'}
                        </button>
                    </div>
                    <p className="text-xs text-slate-600 sm:col-span-3">
                        El período filtra evidencias y actividad. El avance
                        representa el estado al generar. Los reportes permanecen
                        disponibles durante 7 días.
                    </p>
                </form>
                {Object.values(errores ?? {}).map((error, i) => (
                    <p
                        key={i}
                        role="alert"
                        className="rounded-lg bg-red-50 p-3 text-sm text-red-900"
                    >
                        {String(error)}
                    </p>
                ))}
                <p className="rounded-lg bg-amber-50 p-4 text-sm text-amber-950">
                    {datos.nota}
                </p>
                <section
                    className="grid gap-4 md:grid-cols-3"
                    aria-label="Resumen"
                >
                    <article className={tarjeta}>
                        <h2 className="font-semibold">
                            Tiempo promedio por etapa
                        </h2>
                        <p className="mt-3 text-3xl font-bold">
                            {datos.promedio_dias_etapa === null
                                ? 'Sin historial'
                                : `${datos.promedio_dias_etapa} días`}
                        </p>
                        <p className="mt-2 text-sm text-slate-600">
                            {datos.muestra_etapas} etapas completas medidas. Los
                            tiempos antiguos desconocidos se excluyen.
                        </p>
                    </article>
                    <article className={tarjeta}>
                        <h2 className="font-semibold">
                            Asociados preparados en el alcance
                        </h2>
                        <p className="mt-3 text-3xl font-bold">
                            {datos.asociados.preparados} /{' '}
                            {datos.asociados.total}
                        </p>
                        <p className="mt-2 text-sm text-slate-600">
                            {datos.asociados.porcentaje ?? 'Sin datos'} %.
                            Preparación documental y ruta cubierta; confirmar
                            alcance comercial.
                        </p>
                    </article>
                    <article className={tarjeta}>
                        <h2 className="font-semibold">Alertas</h2>
                        <p className="mt-3 text-3xl font-bold">
                            {datos.alertas.length}
                        </p>
                        <p className="mt-2 text-sm text-slate-600">
                            Vencimientos y fuentes que requieren revisión.
                            Última actualización:{' '}
                            {new Date(datos.generado_en).toLocaleString(
                                'es-PE',
                                { timeZone: 'America/Lima' },
                            )}
                            .
                        </p>
                    </article>
                </section>
                <section className={tarjeta}>
                    <h2 className="text-lg font-bold">
                        Avance de ruta por predio
                    </h2>
                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        {datos.predios.map((p) => (
                            <article
                                key={p.id}
                                className="rounded-lg border border-slate-200 p-4"
                            >
                                <h3 className="font-semibold">{p.nombre}</h3>
                                <p className="text-sm text-slate-600">
                                    {p.productor} · {p.cultivo}
                                </p>
                                <p className="my-2 font-bold">
                                    {p.avance === null
                                        ? 'Sin datos suficientes'
                                        : `${p.avance} % completado`}
                                </p>
                                <progress
                                    className="h-3 w-full accent-emerald-700"
                                    max={100}
                                    value={p.avance ?? 0}
                                    aria-label={`Avance de ${p.nombre}`}
                                />
                                <p className="mt-2 text-xs">
                                    {p.cobertura
                                        ? 'Ruta priorizada cubierta'
                                        : 'Cobertura parcial: confirmar requisitos adicionales'}
                                </p>
                            </article>
                        ))}
                        {datos.predios.length === 0 && (
                            <p>Sin predios para este alcance.</p>
                        )}
                    </div>
                </section>
                <section className={tarjeta}>
                    <h2 className="text-lg font-bold">
                        Preparación de certificaciones
                    </h2>
                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        {datos.certificaciones.map((c) => (
                            <article
                                key={c.id}
                                className="rounded-lg border p-4"
                            >
                                <h3 className="font-semibold">{c.nombre}</h3>
                                <p>
                                    {c.preparacion ?? 'Sin datos'} % ·{' '}
                                    {c.organizados} de {c.pasos} pasos
                                    organizados y completos
                                </p>
                                <p className="mt-2 text-xs text-amber-900">
                                    {c.vigencias_sin_confirmar} archivos sin
                                    fecha de vencimiento confirmada.
                                </p>
                            </article>
                        ))}
                        {datos.certificaciones.length === 0 && (
                            <p>
                                No hay certificaciones para los filtros
                                seleccionados.
                            </p>
                        )}
                    </div>
                </section>
                <section className={tarjeta}>
                    <h2 className="text-lg font-bold">
                        Requisitos con mayor tiempo abierto
                    </h2>
                    <div className="mt-3 space-y-3">
                        {datos.cuellos.map((r) => (
                            <article key={r.id} className="border-b py-3">
                                <h3 className="font-semibold">{r.nombre}</h3>
                                <p className="text-sm">
                                    {r.etapa} ·{' '}
                                    {r.dias_en_estado === null
                                        ? 'Inicio histórico desconocido'
                                        : `${r.dias_en_estado} días en ${r.estado}`}
                                </p>
                                <p className="text-xs text-slate-600">
                                    {r.estimacion
                                        ? `Cierre estimado: ${r.estimacion}. ${r.muestra} observaciones comparables. ${r.riesgo_retraso ? 'Riesgo de retraso.' : ''}`
                                        : 'Sin historial comparable suficiente para estimar cierre.'}
                                </p>
                            </article>
                        ))}
                        {datos.cuellos.length === 0 && (
                            <p>No hay requisitos en proceso.</p>
                        )}
                    </div>
                </section>
                <section className={tarjeta}>
                    <h2 className="text-lg font-bold">Alertas de vigencia</h2>
                    <ul className="mt-3 space-y-2">
                        {datos.alertas.map((a, i) => (
                            <li
                                key={i}
                                className="rounded-lg bg-amber-50 p-3 text-sm"
                            >
                                {a.nombre} — {a.nivel.replaceAll('_', ' ')}{' '}
                                {a.fecha && `(${a.fecha})`}
                            </li>
                        ))}
                    </ul>
                    {datos.alertas.length === 0 && (
                        <p className="mt-3">Sin alertas detectadas.</p>
                    )}
                </section>
                <section className={tarjeta}>
                    <h2 className="text-lg font-bold">
                        Ruta completa y dependencias
                    </h2>
                    <div className="mt-3 space-y-2">
                        {datos.requisitos.map((r) => (
                            <article
                                key={r.id}
                                className="flex flex-wrap justify-between gap-2 border-b py-3"
                            >
                                <span>{r.nombre}</span>
                                <div className="text-sm">
                                    <strong>
                                        {r.estado.replaceAll('_', ' ')}
                                    </strong>
                                    {r.pendientes.length > 0 && (
                                        <p className="text-amber-900">
                                            Pendiente: {r.pendientes.join(', ')}
                                        </p>
                                    )}
                                </div>
                            </article>
                        ))}
                    </div>
                </section>
                <section className={tarjeta}>
                    <h2 className="text-lg font-bold">Reportes solicitados</h2>
                    <div className="mt-3 space-y-3">
                        {reportes.map((r) => (
                            <article
                                key={r.id}
                                className="flex flex-wrap items-center justify-between gap-3 border-b py-3"
                            >
                                <div>
                                    <p className="font-semibold">
                                        {r.estado.replaceAll('_', ' ')} ·{' '}
                                        {fechaLocal(r.created_at)}
                                    </p>
                                    {r.error && (
                                        <p className="text-sm text-red-800">
                                            {r.error}
                                        </p>
                                    )}
                                    <p className="text-xs text-slate-600">
                                        Disponible hasta{' '}
                                        {fechaLocal(r.vence_en)}
                                    </p>
                                </div>
                                <div className="flex gap-3">
                                    {r.estado === 'listo' && (
                                        <>
                                            <a
                                                className="font-semibold text-emerald-800 underline"
                                                href={`/reportes/${r.id}/descargar/pdf`}
                                            >
                                                Descargar PDF
                                            </a>
                                            <a
                                                className="font-semibold text-emerald-800 underline"
                                                href={`/reportes/${r.id}/descargar/xlsx`}
                                            >
                                                Descargar Excel
                                            </a>
                                        </>
                                    )}
                                    {r.estado === 'fallido' && (
                                        <button
                                            className={boton}
                                            onClick={() =>
                                                router.post(
                                                    `/reportes/${r.id}/reintentar`,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Reintentar
                                        </button>
                                    )}
                                </div>
                            </article>
                        ))}
                        {reportes.length === 0 && (
                            <p>Aún no solicitaste reportes.</p>
                        )}
                    </div>
                </section>
            </main>
        </>
    );
}
