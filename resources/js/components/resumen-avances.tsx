import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

type Resumen = {
    promedio_dias_etapa: number | null;
    muestra_etapas: number;
    alertas: unknown[];
    cuellos: unknown[];
};
export default function ResumenAvances() {
    const props = usePage().props as unknown as {
        predio?: { id: number };
        predios_disponibles?: { id: number; nombre_unidad: string }[];
        sin_datos?: boolean;
        seguimientoEnabled?: boolean;
    };
    const [datos, setDatos] = useState<Resumen | null>(null);
    useEffect(() => {
        if (props.seguimientoEnabled === false) return;
        const controlador = new AbortController();
        const cargar = () => {
            if (!document.hidden)
                void fetch(
                    `/indicadores${props.predio ? `?predio_id=${props.predio.id}` : ''}`,
                    {
                        headers: { Accept: 'application/json' },
                        signal: controlador.signal,
                    },
                )
                    .then((r) => (r.ok ? (r.json() as Promise<Resumen>) : null))
                    .then(setDatos)
                    .catch(() => undefined);
        };
        cargar();
        const intervalo = window.setInterval(cargar, 30000);
        return () => {
            controlador.abort();
            window.clearInterval(intervalo);
        };
    }, [props.predio?.id, props.seguimientoEnabled]);
    if (props.seguimientoEnabled === false) return null;
    return (
        <section className="m-4 space-y-3 rounded-xl border border-emerald-200 bg-white p-5 text-slate-900 sm:m-8">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="text-lg font-bold">
                    Seguimiento de preparación
                </h2>
                <Link
                    className="font-semibold text-emerald-800 underline"
                    href="/indicadores"
                >
                    Ver indicadores y generar reportes
                </Link>
            </div>
            {(props.predios_disponibles?.length ?? 0) > 1 && (
                <label className="grid gap-1 text-sm">
                    Predio seleccionado
                    <select
                        className="min-h-11 rounded-lg border p-2"
                        value={props.predio?.id ?? ''}
                        onChange={(e) =>
                            router.get(window.location.pathname, {
                                predio_id: e.target.value,
                            })
                        }
                    >
                        {props.predios_disponibles?.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.nombre_unidad}
                            </option>
                        ))}
                    </select>
                </label>
            )}
            {props.sin_datos && (
                <p className="text-sm">
                    Sin requisitos suficientes para calcular avance.
                </p>
            )}
            <div className="grid gap-3 sm:grid-cols-3">
                <p>
                    <strong>
                        {datos?.promedio_dias_etapa === null || !datos
                            ? 'Sin historial'
                            : `${datos.promedio_dias_etapa} días`}
                    </strong>
                    <br />
                    <span className="text-xs">
                        Promedio por etapa ({datos?.muestra_etapas ?? 0}{' '}
                        medidas)
                    </span>
                </p>
                <p>
                    <strong>{datos?.cuellos.length ?? '…'}</strong>
                    <br />
                    <span className="text-xs">
                        Requisitos abiertos en seguimiento
                    </span>
                </p>
                <p>
                    <strong>{datos?.alertas.length ?? '…'}</strong>
                    <br />
                    <span className="text-xs">
                        Alertas de vigencia y fuentes
                    </span>
                </p>
            </div>
        </section>
    );
}
