import { Link, router } from '@inertiajs/react';
import { ArrowRight, Leaf, Map, Archive, RotateCcw } from 'lucide-react';

export type RutaResumen = {
    id: number;
    tipo: 'exportacion' | 'certificacion';
    nombre: string;
    predio_id: number | null;
    predio: string;
    cultivo: string | null;
    variedad: string | null;
    campana: string | null;
    archivada: boolean;
    total: number;
    completados: number;
    progreso: number;
    url: string;
    siguiente: { nombre: string; url: string } | null;
};

export function RutaCard({
    ruta,
    gestionar = false,
}: {
    ruta: RutaResumen;
    gestionar?: boolean;
}) {
    const Icon = ruta.tipo === 'exportacion' ? Map : Leaf;
    return (
        <article className="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div className="flex items-start gap-3">
                <span className="rounded-xl bg-emerald-50 p-2.5 text-emerald-800">
                    <Icon className="size-5" />
                </span>
                <div className="min-w-0 flex-1">
                    <p className="text-xs font-semibold text-slate-500">
                        {ruta.tipo === 'exportacion'
                            ? 'Exportación'
                            : 'Certificación'}
                        {ruta.archivada && ' · Archivada'}
                    </p>
                    <h2 className="mt-1 text-lg leading-snug font-bold text-slate-900">
                        {ruta.cultivo
                            ? `${ruta.cultivo} ${ruta.variedad ?? ''}`
                            : ruta.predio}
                    </h2>
                    <p className="mt-1 text-sm break-words text-slate-600">
                        {ruta.nombre}
                    </p>
                </div>
            </div>
            <p className="mt-3 text-xs text-slate-500">
                {[ruta.predio, ruta.campana].filter(Boolean).join(' · ')}
            </p>
            <div className="mt-5 flex items-center justify-between text-sm">
                <span>
                    {ruta.total
                        ? `${ruta.completados} de ${ruta.total} pasos`
                        : 'Ruta por revisar con el equipo'}
                </span>
                <strong>{ruta.progreso}%</strong>
            </div>
            <div
                role="progressbar"
                aria-label={`Avance de ${ruta.nombre}`}
                aria-valuenow={ruta.progreso}
                aria-valuemin={0}
                aria-valuemax={100}
                className="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"
            >
                <div
                    className="h-full rounded-full bg-emerald-700"
                    style={{ width: `${ruta.progreso}%` }}
                />
            </div>
            <Link
                href={ruta.url}
                className="mt-5 inline-flex min-h-11 items-center justify-between rounded-xl bg-emerald-700 px-4 font-semibold text-white hover:bg-emerald-800"
            >
                {ruta.archivada ? 'Ver historial' : 'Continuar'}
                <ArrowRight className="size-4" />
            </Link>
            {gestionar && (
                <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm">
                    {ruta.tipo === 'exportacion' && (
                        <Link
                            className="inline-flex min-h-11 items-center font-medium text-slate-600 hover:underline"
                            href={`/predio/crear?predio_id=${ruta.id}`}
                        >
                            Editar o cambiar cultivo
                        </Link>
                    )}
                    <button
                        type="button"
                        onClick={() =>
                            router.patch(
                                `/mis-rutas/${ruta.tipo}/${ruta.id}/archivo`,
                                { archivada: !ruta.archivada },
                                { preserveScroll: true },
                            )
                        }
                        className="inline-flex min-h-11 items-center gap-1.5 text-slate-600 hover:text-emerald-800"
                    >
                        {ruta.archivada ? (
                            <RotateCcw className="size-4" />
                        ) : (
                            <Archive className="size-4" />
                        )}
                        {ruta.archivada ? 'Recuperar' : 'Archivar'}
                    </button>
                </div>
            )}
        </article>
    );
}
