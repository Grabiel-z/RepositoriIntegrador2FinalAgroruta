import { useForm } from '@inertiajs/react';
import {
    Workspace,
    Section,
    Field,
    inputClass,
    buttonClass,
} from '@/components/gestion';
import { store, update } from '@/routes/administracion/fuentes';
import type { Fuente } from '@/types/soporte';

const estadoFuente = {
    vigente: {
        etiqueta: 'Vigente',
        clase: 'bg-emerald-100 text-emerald-800',
    },
    por_revisar: {
        etiqueta: 'Por revisar',
        clase: 'bg-amber-100 text-amber-900',
    },
    retirada: {
        etiqueta: 'Retirada',
        clase: 'bg-slate-200 text-slate-700',
    },
} as const;

function detalleVersiones(cantidad: number) {
    return `${cantidad} ${cantidad === 1 ? 'versión vinculada' : 'versiones vinculadas'}`;
}

function estadoVigencia(fuente: Fuente, hoy: string) {
    if (fuente.estado_revision === 'retirada') return 'Retirada';
    if (!fuente.vigente_hasta) return 'Sin fecha de vencimiento';
    if (fuente.vigente_hasta.slice(0, 10) < hoy) return 'Vencida';
    return 'Vigente hasta '+fuente.vigente_hasta.slice(0, 10);
}

function FormularioFuente({ fuente }: { fuente?: Fuente }) {
    const form = useForm({
        codigo: fuente?.codigo ?? '',
        autoridad: fuente?.autoridad ?? '',
        titulo: fuente?.titulo ?? '',
        url: fuente?.url ?? '',
        estado_revision: fuente?.estado_revision ?? 'por_revisar',
        verificada_en: fuente?.verificada_en?.slice(0, 10) ?? '',
        vigente_desde: fuente?.vigente_desde?.slice(0, 10) ?? '',
        vigente_hasta: fuente?.vigente_hasta?.slice(0, 10) ?? '',
        motivo: '',
    });
    return (
        <form
            className="grid gap-3 sm:grid-cols-2"
            onSubmit={(e) => {
                e.preventDefault();
                form.transform((datos) => ({
                    ...datos,
                    url: datos.url || null,
                    verificada_en: datos.verificada_en || null,
                    vigente_desde: datos.vigente_desde || null,
                    vigente_hasta: datos.vigente_hasta || null,
                }));
                if (fuente)
                    form.patch(update.url(fuente.id), { preserveScroll: true });
                else form.post(store.url(), { onSuccess: () => form.reset() });
            }}
        >
            <Field label="Código">
                <input
                    className={inputClass}
                    required
                    maxLength={80}
                    value={form.data.codigo}
                    onChange={(e) =>
                        form.setData('codigo', e.target.value.toUpperCase())
                    }
                />
            </Field>
            <Field label="Autoridad">
                <input
                    className={inputClass}
                    required
                    maxLength={255}
                    value={form.data.autoridad}
                    onChange={(e) => form.setData('autoridad', e.target.value)}
                />
            </Field>
            <Field label="Título">
                <input
                    className={inputClass}
                    required
                    maxLength={255}
                    value={form.data.titulo}
                    onChange={(e) => form.setData('titulo', e.target.value)}
                />
            </Field>
            <Field label="Enlace de respaldo">
                <input
                    type="url"
                    className={inputClass}
                    value={form.data.url}
                    onChange={(e) => form.setData('url', e.target.value)}
                />
            </Field>
            <Field label="Estado de revisión">
                <select
                    className={inputClass}
                    value={form.data.estado_revision}
                    onChange={(e) =>
                        form.setData('estado_revision', e.target.value)
                    }
                >
                    <option value="por_revisar">Por revisar</option>
                    <option value="vigente">Revisada y vigente</option>
                    <option value="retirada">Retirada</option>
                </select>
            </Field>
            <Field label="Fecha de revisión">
                <input
                    type="date"
                    className={inputClass}
                    value={form.data.verificada_en}
                    onChange={(e) =>
                        form.setData('verificada_en', e.target.value)
                    }
                />
            </Field>
            <Field label="Vigente desde">
                <input
                    type="date"
                    className={inputClass}
                    value={form.data.vigente_desde}
                    onChange={(e) =>
                        form.setData('vigente_desde', e.target.value)
                    }
                />
            </Field>
            <Field label="Vigente hasta">
                <input
                    type="date"
                    className={inputClass}
                    value={form.data.vigente_hasta}
                    onChange={(e) =>
                        form.setData('vigente_hasta', e.target.value)
                    }
                />
            </Field>
            <Field label="Motivo">
                <input
                    className={inputClass}
                    required
                    minLength={5}
                    maxLength={255}
                    value={form.data.motivo}
                    onChange={(e) => form.setData('motivo', e.target.value)}
                />
            </Field>
            <button className={buttonClass} disabled={form.processing}>
                Guardar fuente
            </button>
        </form>
    );
}
export default function Fuentes({ fuentes }: { fuentes: Fuente[] }) {
    const hoy = new Date().toISOString().slice(0, 10);
    const vencePronto = new Date();
    vencePronto.setDate(vencePronto.getDate() + 30);
    const limiteVencimiento = vencePronto.toISOString().slice(0, 10);
    const resumen = fuentes.reduce(
        (acumulado, fuente) => {
            if (fuente.estado_revision === 'vigente') acumulado.vigentes += 1;
            else if (fuente.estado_revision === 'por_revisar')
                acumulado.porRevisar += 1;
            else acumulado.retiradas += 1;

            if (
                fuente.vigente_hasta &&
                fuente.vigente_hasta.slice(0, 10) < hoy
            )
                acumulado.vencidas += 1;

            return acumulado;
        },
        { vigentes: 0, porRevisar: 0, retiradas: 0, vencidas: 0 },
    );
    const maximoVinculos = Math.max(
        1,
        ...fuentes.map((fuente) => fuente.versiones_requisito_count ?? 0),
    );
    const atencion = fuentes.filter((fuente) => {
        const vinculos = fuente.versiones_requisito_count ?? 0;
        return (
            fuente.estado_revision !== 'vigente' ||
            vinculos === 0 ||
            (fuente.vigente_hasta !== null &&
                fuente.vigente_hasta.slice(0, 10) < hoy)
        );
    });
    const proximasAVencer = fuentes.filter(
        (fuente) =>
            fuente.estado_revision !== 'retirada' &&
            fuente.vigente_hasta !== null &&
            fuente.vigente_hasta.slice(0, 10) >= hoy &&
            fuente.vigente_hasta.slice(0, 10) <= limiteVencimiento,
    );
    const sinVerificacion = fuentes.filter(
        (fuente) => !fuente.url || !fuente.verificada_en,
    );
    const reglasSinPublicar = fuentes.filter(
        (fuente) =>
            (fuente.versiones_requisito_count ?? 0) > 0 &&
            (fuente.versiones_activas_count ?? 0) === 0,
    );
    const totalPorEstado = Math.max(
        1,
        resumen.vigentes + resumen.porRevisar + resumen.retiradas,
    );
    const porcentajeVigentes = (resumen.vigentes / totalPorEstado) * 100;
    const porcentajePorRevisar =
        (resumen.porRevisar / totalPorEstado) * 100;

    return (
        <Workspace
            title="Fuentes del catálogo"
            description="Registra enlaces y revisiones del equipo. Esta revisión no aprueba certificaciones de agricultores."
        >
            <Section title="Estado del catálogo">
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    {[
                        ['Vigentes', resumen.vigentes, 'bg-emerald-50 text-emerald-900'],
                        ['Por revisar', resumen.porRevisar, 'bg-amber-50 text-amber-950'],
                        ['Retiradas', resumen.retiradas, 'bg-slate-100 text-slate-800'],
                        ['Vencidas', resumen.vencidas, 'bg-red-50 text-red-900'],
                    ].map(([etiqueta, cantidad, clase]) => (
                        <div key={etiqueta as string} className={`rounded-lg p-4 ${clase}`}>
                            <p className="text-sm font-semibold">{etiqueta}</p>
                            <p className="mt-1 text-3xl font-bold">{cantidad}</p>
                        </div>
                    ))}
                </div>

                <div className="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:flex sm:items-center sm:gap-6">
                    <div
                        role="img"
                        aria-label={`Estado de ${fuentes.length} fuentes: ${resumen.vigentes} vigentes, ${resumen.porRevisar} por revisar y ${resumen.retiradas} retiradas`}
                        className="mx-auto grid h-28 w-28 shrink-0 place-items-center rounded-full sm:mx-0"
                        style={{
                            background: `conic-gradient(#059669 0 ${porcentajeVigentes}%, #f59e0b ${porcentajeVigentes}% ${porcentajeVigentes + porcentajePorRevisar}%, #94a3b8 ${porcentajeVigentes + porcentajePorRevisar}% 100%)`,
                        }}
                    >
                        <span className="grid h-20 w-20 place-items-center rounded-full bg-white text-center">
                            <strong className="text-2xl text-slate-950">
                                {fuentes.length}
                            </strong>
                            <span className="text-xs font-semibold text-slate-600">
                                fuentes
                            </span>
                        </span>
                    </div>
                    <div className="mt-4 sm:mt-0">
                        <h3 className="font-semibold text-slate-900">
                            Distribución de vigencia
                        </h3>
                        <p className="mt-1 text-sm text-slate-600">
                            Vista rápida del estado operativo del catálogo. Las vencidas se conservan como alerta independiente porque pueden pertenecer a distintos estados de revisión.
                        </p>
                        <div className="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-sm font-semibold text-slate-700">
                            <span className="flex items-center gap-2"><i className="h-2.5 w-2.5 rounded-full bg-emerald-600" /> Vigentes</span>
                            <span className="flex items-center gap-2"><i className="h-2.5 w-2.5 rounded-full bg-amber-500" /> Por revisar</span>
                            <span className="flex items-center gap-2"><i className="h-2.5 w-2.5 rounded-full bg-slate-400" /> Retiradas</span>
                        </div>
                    </div>
                </div>

                <div className="grid gap-3 lg:grid-cols-3">
                    <CatalogAlert
                        title="Próximas a vencer"
                        count={proximasAVencer.length}
                        tone="amber"
                        description="Revisa estas fuentes antes de los próximos 30 días."
                        fuentes={proximasAVencer}
                        hoy={hoy}
                    />
                    <CatalogAlert
                        title="Sin enlace verificado"
                        count={sinVerificacion.length}
                        tone="sky"
                        description="Necesitan URL y fecha de revisión para sustentar su vigencia."
                        fuentes={sinVerificacion}
                        hoy={hoy}
                    />
                    <CatalogAlert
                        title="Reglas sin publicar"
                        count={reglasSinPublicar.length}
                        tone="violet"
                        description="Tienen versiones registradas, pero ninguna regla activa para la ruta."
                        fuentes={reglasSinPublicar}
                        hoy={hoy}
                    />
                </div>

                <div className="grid gap-5 lg:grid-cols-2">
                    <section aria-labelledby="impacto-fuentes">
                        <h3 id="impacto-fuentes" className="font-semibold">
                            Impacto por fuente
                        </h3>
                        <p className="mt-1 text-sm text-slate-600">
                            Las barras muestran cuántas versiones del catálogo dependen de cada fuente.
                        </p>
                        <ul className="mt-4 space-y-3">
                            {[...fuentes]
                                .sort((a, b) =>
                                    (b.versiones_requisito_count ?? 0) -
                                    (a.versiones_requisito_count ?? 0),
                                )
                                .map((fuente) => {
                                    const cantidad = fuente.versiones_requisito_count ?? 0;
                                    return (
                                        <li key={fuente.id}>
                                            <div className="flex justify-between gap-3 text-sm">
                                                <span className="truncate font-medium" title={fuente.titulo}>
                                                    {fuente.titulo}
                                                </span>
                                                <span className="shrink-0 text-slate-600">
                                                    {detalleVersiones(cantidad)}
                                                </span>
                                            </div>
                                            <div
                                                className="mt-1 h-2 overflow-hidden rounded-full bg-slate-100"
                                                role="progressbar"
                                                aria-label={`${fuente.titulo}: ${detalleVersiones(cantidad)}`}
                                                aria-valuemin={0}
                                                aria-valuemax={maximoVinculos}
                                                aria-valuenow={cantidad}
                                            >
                                                <div
                                                    className="h-full rounded-full bg-emerald-600"
                                                    style={{ width: `${(cantidad / maximoVinculos) * 100}%` }}
                                                />
                                            </div>
                                        </li>
                                    );
                                })}
                        </ul>
                    </section>

                    <section aria-labelledby="atencion-fuentes">
                        <h3 id="atencion-fuentes" className="font-semibold">
                            Requieren atención
                        </h3>
                        <p className="mt-1 text-sm text-slate-600">
                            Fuentes pendientes de revisión, vencidas o sin reglas vinculadas.
                        </p>
                        {atencion.length > 0 ? (
                            <ul className="mt-4 space-y-2">
                                {atencion.map((fuente) => (
                                    <li key={fuente.id} className="rounded-lg border border-slate-200 p-3 text-sm">
                                        <p className="font-semibold">{fuente.titulo}</p>
                                        <p className="mt-1 text-slate-600">
                                            {estadoVigencia(fuente, hoy)} · {detalleVersiones(fuente.versiones_requisito_count ?? 0)}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900">
                                Todas las fuentes están vigentes y vinculadas.
                            </p>
                        )}
                    </section>
                </div>
            </Section>
            <Section title="Registrar fuente">
                <FormularioFuente />
            </Section>
            <Section title="Fuentes existentes">
                {fuentes.map((fuente) => (
                    <details
                        key={fuente.id}
                        className="border-b border-slate-200 py-4"
                    >
                        <summary className="flex cursor-pointer flex-wrap items-center gap-2 pr-6 font-semibold">
                            <span>{fuente.titulo}</span>
                            <span
                                className={`rounded-full px-2.5 py-1 text-xs font-bold ${estadoFuente[fuente.estado_revision as keyof typeof estadoFuente]?.clase ?? 'bg-slate-100 text-slate-700'}`}
                            >
                                {estadoFuente[fuente.estado_revision as keyof typeof estadoFuente]?.etiqueta ?? fuente.estado_revision}
                            </span>
                            <span className="text-sm font-medium text-slate-600">
                                {detalleVersiones(fuente.versiones_requisito_count ?? 0)}
                            </span>
                        </summary>
                        <div className="mt-4">
                            <p className="mb-3 text-sm text-amber-800">
                                Cambiar la vigencia afecta las reglas
                                vinculadas. Sus expedientes históricos
                                permanecen.
                            </p>
                            <FormularioFuente fuente={fuente} />
                        </div>
                    </details>
                ))}
            </Section>
        </Workspace>
    );
}

function CatalogAlert({
    title,
    count,
    tone,
    description,
    fuentes,
    hoy,
}: {
    title: string;
    count: number;
    tone: 'amber' | 'sky' | 'violet';
    description: string;
    fuentes: Fuente[];
    hoy: string;
}) {
    const tones = {
        amber: 'border-amber-200 bg-amber-50 text-amber-950',
        sky: 'border-sky-200 bg-sky-50 text-sky-950',
        violet: 'border-violet-200 bg-violet-50 text-violet-950',
    };

    return (
        <section className={`rounded-xl border p-4 ${tones[tone]}`}>
            <p className="text-sm font-bold">{title}</p>
            <p className="mt-1 text-3xl font-black">{count}</p>
            <p className="mt-2 text-sm leading-5">{description}</p>
            {fuentes.length > 0 && (
                <ul className="mt-3 space-y-1.5 border-t border-current/15 pt-3 text-sm">
                    {fuentes.slice(0, 3).map((fuente) => (
                        <li key={fuente.id} className="truncate" title={fuente.titulo}>
                            {fuente.titulo}
                            {title === 'Próximas a vencer' && (
                                <span className="ml-1 text-xs opacity-80">
                                    ({estadoVigencia(fuente, hoy)})
                                </span>
                            )}
                        </li>
                    ))}
                    {fuentes.length > 3 && (
                        <li className="text-xs font-semibold">
                            + {fuentes.length - 3} más en la lista de fuentes
                        </li>
                    )}
                </ul>
            )}
        </section>
    );
}
