import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import {
    Workspace,
    Section,
    Field,
    Pagination,
    fecha,
    inputClass,
    buttonClass,
} from '@/components/gestion';
import { actividad } from '@/routes/administracion';
import type { Pagina } from '@/types/soporte';
type Registro = {
    id: number;
    accion: string;
    recurso_id: number | null;
    recurso_tipo: string | null;
    actor: { name: string } | null;
    created_at: string;
    datos: Record<string, unknown> | null;
};
export default function Actividad({
    registros,
    filtros,
    resumen,
}: {
    registros: Pagina<Registro>;
    filtros: { q?: string; tipo?: TipoAuditoria; desde?: string; hasta?: string };
    resumen: Record<TipoAuditoria, number>;
}) {
    const [q, setQ] = useState(filtros.q ?? '');
    const [desde, setDesde] = useState(filtros.desde ?? '');
    const [hasta, setHasta] = useState(filtros.hasta ?? '');
    const [tipo, setTipo] = useState<TipoAuditoria | ''>(filtros.tipo ?? '');
    return (
        <Workspace
            title="Actividad administrativa"
            description="Historial consultable de cuentas, solicitudes, catálogo y fuentes."
        >
            <Section title="Resumen de trazabilidad">
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    {(Object.entries(etiquetasTipo) as [TipoAuditoria, string][]).map(
                        ([clave, etiqueta]) => (
                            <Link
                                key={clave}
                                href={actividad.url({
                                    query: {
                                        q: filtros.q,
                                        desde: filtros.desde,
                                        hasta: filtros.hasta,
                                        tipo: clave,
                                    },
                                })}
                                className={`rounded-xl border p-4 transition-colors ${
                                    filtros.tipo === clave
                                        ? 'border-emerald-300 bg-emerald-50'
                                        : 'border-slate-200 bg-white hover:border-slate-300'
                                }`}
                            >
                                <p className="text-sm font-semibold text-slate-600">
                                    {etiqueta}
                                </p>
                                <p className="mt-2 text-3xl font-bold text-slate-950">
                                    {resumen[clave]}
                                </p>
                                <p className="mt-1 text-xs text-slate-500">
                                    eventos registrados
                                </p>
                            </Link>
                        ),
                    )}
                </div>
            </Section>
            <Section>
                <form
                    className="flex flex-wrap items-end gap-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            actividad.url(),
                            { q, tipo, desde, hasta },
                            { preserveState: true },
                        );
                    }}
                >
                    <Field label="Acción o responsable">
                        <input
                            className={inputClass}
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                        />
                    </Field>
                    <Field label="Ámbito">
                        <select
                            className={inputClass}
                            value={tipo}
                            onChange={(e) =>
                                setTipo(e.target.value as TipoAuditoria | '')
                            }
                        >
                            <option value="">Todos</option>
                            {(Object.entries(etiquetasTipo) as [
                                TipoAuditoria,
                                string,
                            ][]).map(([clave, etiqueta]) => (
                                <option key={clave} value={clave}>
                                    {etiqueta}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Desde">
                        <input
                            type="date"
                            className={inputClass}
                            value={desde}
                            onChange={(e) => setDesde(e.target.value)}
                        />
                    </Field>
                    <Field label="Hasta">
                        <input
                            type="date"
                            className={inputClass}
                            value={hasta}
                            onChange={(e) => setHasta(e.target.value)}
                        />
                    </Field>
                    <button className={buttonClass}>Buscar</button>
                </form>
            </Section>
            <Section>
                {registros.data.length === 0 && (
                    <p>No hay actividad registrada.</p>
                )}
                {registros.data.map((registro) => (
                    <article
                        key={registro.id}
                        className="border-b border-slate-100 py-3"
                    >
                        <p className="font-semibold">{registro.accion}</p>
                        <p className="text-sm text-slate-600">
                            {registro.actor?.name ?? 'Cuenta eliminada'} ·{' '}
                            {fecha(registro.created_at)} ·{' '}
                            {etiquetaRecurso(registro.recurso_tipo)} #{registro.recurso_id ?? '—'}
                        </p>
                        {detalleRegistro(registro.datos) && (
                            <p className="mt-1 text-sm text-slate-700">
                                {detalleRegistro(registro.datos)}
                            </p>
                        )}
                    </article>
                ))}
                <Pagination pagina={registros} />
            </Section>
        </Workspace>
    );
}

type TipoAuditoria = 'cuentas' | 'solicitudes' | 'catalogo' | 'fuentes';

const etiquetasTipo: Record<TipoAuditoria, string> = {
    cuentas: 'Cuentas',
    solicitudes: 'Solicitudes',
    catalogo: 'Catálogo',
    fuentes: 'Fuentes',
};

function etiquetaRecurso(recurso: string | null): string {
    const etiquetas: Record<string, string> = {
        'App\\Models\\User': 'Cuenta',
        'App\\Models\\SolicitudSoporte': 'Solicitud',
        'App\\Models\\CatalogoRequisito': 'Requisito',
        'App\\Models\\VersionRequisito': 'Versión',
        'App\\Models\\FuenteRegulatoria': 'Fuente',
    };

    return recurso ? (etiquetas[recurso] ?? 'Referencia') : 'Referencia';
}

function detalleRegistro(datos: Record<string, unknown> | null): string | null {
    if (!datos) {
        return null;
    }

    const etiquetas: Record<string, string> = {
        motivo: 'Motivo',
        version: 'Versión',
        rol: 'Rol',
        estado: 'Estado',
        resultado: 'Resultado',
    };
    const detalle = Object.entries(etiquetas)
        .filter(([clave]) => typeof datos[clave] === 'string')
        .map(([clave, etiqueta]) => `${etiqueta}: ${datos[clave]}`)
        .join(' · ');

    return detalle || null;
}
