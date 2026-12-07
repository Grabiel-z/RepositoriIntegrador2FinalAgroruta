import { Head, Link } from '@inertiajs/react';
import { ArrowRight, MessageCircle, Upload, Sprout } from 'lucide-react';
import { RutaCard, type RutaResumen } from '@/components/ruta-card';
import { buttonClass, secondaryClass } from '@/components/gestion';

type Predio = {
    id: number;
    nombre_unidad: string;
    cultivo: string;
    variedad: string;
    campana?: string;
    archivado_en?: string | null;
};
type Requisito = { id: number; nombre: string; estado: string };
export default function Dashboard({
    predio,
    requisitos,
    rutas = [],
    cobertura_mvp = true,
}: {
    predio: Predio | null;
    requisitos: Requisito[];
    rutas?: RutaResumen[];
    cobertura_mvp?: boolean;
}) {
    const activas = rutas.filter((r) => !r.archivada);
    const actual = predio
        ? activas.find((r) => r.tipo === 'exportacion' && r.id === predio.id)
        : null;
    const siguiente = requisitos.find((r) =>
        ['en_proceso', 'en_revision'].includes(r.estado),
    );
    return (
        <>
            <Head title="Inicio" />
            <main className="mx-auto max-w-5xl space-y-6 px-4 py-6 sm:p-8">
                <header>
                    <h1 className="text-2xl font-bold text-slate-900 sm:text-3xl">
                        Tu próximo paso
                    </h1>
                    <p className="mt-2 text-sm text-slate-600">
                        Continúa donde te quedaste o elige otra de tus rutas.
                    </p>
                </header>
                {actual && predio ? (
                    <section className="rounded-2xl border border-emerald-200 bg-white p-5 shadow-xs sm:p-6">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p className="text-sm font-semibold text-emerald-800">
                                    {predio.cultivo} {predio.variedad}
                                </p>
                                <p className="mt-1 text-xs text-slate-500">
                                    {[predio.nombre_unidad, predio.campana]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </p>
                            </div>
                            <Link
                                href="/mis-rutas"
                                className="inline-flex min-h-11 items-center text-sm font-semibold text-emerald-800 hover:underline"
                            >
                                Cambiar de ruta
                            </Link>
                        </div>
                        <h2 className="mt-5 text-xl font-bold text-slate-900">
                            {siguiente?.nombre ??
                                (requisitos.length &&
                                requisitos.every(
                                    (r) => r.estado === 'completado',
                                )
                                    ? 'Completaste los pasos de esta ruta'
                                    : 'Revisa qué aplica a tu cultivo')}
                        </h2>
                        {!cobertura_mvp && (
                            <p className="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                                La información de esta combinación es parcial.
                                Puedes organizar tus documentos y consultar al
                                equipo.
                            </p>
                        )}
                        <div className="mt-5 flex flex-wrap gap-3">
                            <Link
                                className={`${buttonClass} gap-2`}
                                href={
                                    siguiente
                                        ? `/requisitos/${siguiente.id}`
                                        : actual.url
                                }
                            >
                                {siguiente
                                    ? 'Continuar este paso'
                                    : 'Ver mi ruta'}
                                <ArrowRight className="size-4" />
                            </Link>
                            <Link
                                className={secondaryClass}
                                href={`/predio/crear?predio_id=${predio.id}`}
                            >
                                Editar o cambiar cultivo
                            </Link>
                        </div>
                        <p className="mt-4 text-sm text-slate-500">
                            {actual.completados} de {actual.total} pasos
                            completados · {actual.progreso}% de avance
                        </p>
                    </section>
                ) : !activas.length ? (
                    <section className="rounded-2xl border border-slate-200 bg-white p-6">
                        <Sprout className="mb-4 size-8 text-emerald-700" />
                        <h2 className="text-xl font-bold">
                            Preparemos tu primera ruta
                        </h2>
                        <p className="mt-2 text-slate-600">
                            Registra tu cultivo y te mostraremos los pasos
                            disponibles.
                        </p>
                        <Link
                            className={`${buttonClass} mt-5`}
                            href="/predio/crear"
                        >
                            Registrar mi cultivo
                        </Link>
                    </section>
                ) : null}
                <div className="grid gap-3 sm:grid-cols-2">
                    <Link
                        href={`/mis-archivos?subir=1${predio ? `&predio_id=${predio.id}` : ''}`}
                        className="flex min-h-20 items-center gap-3 rounded-xl border bg-white p-4 hover:border-emerald-400"
                    >
                        <Upload className="size-5 text-emerald-700" />
                        <div>
                            <strong className="block">Subir documentos</strong>
                            <span className="text-sm text-slate-500">
                                Guárdalos en el paso que corresponde
                            </span>
                        </div>
                    </Link>
                    <Link
                        href={`/ayuda/solicitudes/crear${predio ? `?predio_id=${predio.id}` : ''}`}
                        className="flex min-h-20 items-center gap-3 rounded-xl border bg-white p-4 hover:border-emerald-400"
                    >
                        <MessageCircle className="size-5 text-emerald-700" />
                        <div>
                            <strong className="block">Pedir ayuda</strong>
                            <span className="text-sm text-slate-500">
                                Escribe al equipo y adjunta tus archivos
                            </span>
                        </div>
                    </Link>
                </div>
                {!!activas.length && (
                    <section>
                        <div className="mb-4 flex items-center justify-between">
                            <h2 className="text-lg font-bold">
                                Tus rutas en curso
                            </h2>
                            <Link
                                href="/mis-rutas"
                                className="inline-flex min-h-11 items-center text-sm font-semibold text-emerald-800"
                            >
                                Ver todas ({activas.length})
                            </Link>
                        </div>
                        <div className="grid gap-4 md:grid-cols-2">
                            {activas.slice(0, 4).map((r) => (
                                <RutaCard key={`${r.tipo}:${r.id}`} ruta={r} />
                            ))}
                        </div>
                    </section>
                )}
                <div className="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    <Link
                        href="/indicadores"
                        className="inline-flex min-h-11 items-center text-slate-600 underline"
                    >
                        Avances y reportes
                    </Link>
                    <Link
                        href="/ayuda/solicitudes"
                        className="inline-flex min-h-11 items-center text-slate-600 underline"
                    >
                        Mis conversaciones con soporte
                    </Link>
                </div>
            </main>
        </>
    );
}
