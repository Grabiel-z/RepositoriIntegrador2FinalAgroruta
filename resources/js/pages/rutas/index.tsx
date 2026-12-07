import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { Plus, Search, Sprout } from 'lucide-react';
import { RutaCard, type RutaResumen } from '@/components/ruta-card';
import { buttonClass, secondaryClass } from '@/components/gestion';

export default function MisRutas({ rutas }: { rutas: RutaResumen[] }) {
    const [historial, setHistorial] = useState(false);
    const [q, setQ] = useState('');
    const visibles = rutas.filter(
        (r) =>
            r.archivada === historial &&
            `${r.cultivo} ${r.variedad} ${r.predio} ${r.nombre} ${r.campana}`
                .toLocaleLowerCase()
                .includes(q.toLocaleLowerCase()),
    );
    return (
        <>
            <Head title="Mis rutas" />
            <main className="mx-auto max-w-5xl space-y-6 px-4 py-6 sm:p-8">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-slate-900 sm:text-3xl">
                            Mis rutas
                        </h1>
                        <p className="mt-2 text-sm text-slate-600">
                            Todos tus cultivos y certificaciones, cada uno con
                            su propio avance.
                        </p>
                    </div>
                    <details className="relative">
                        <summary
                            className={`${buttonClass} cursor-pointer list-none gap-2`}
                        >
                            <Plus className="size-4" />
                            Nueva ruta
                        </summary>
                        <div className="absolute right-0 z-20 mt-2 w-72 space-y-2 rounded-xl border border-slate-200 bg-white p-3 shadow-lg">
                            <Link
                                href="/predio/crear"
                                className="block rounded-lg p-3 hover:bg-emerald-50"
                            >
                                <strong>Exportar un cultivo</strong>
                                <span className="mt-1 block text-sm text-slate-600">
                                    Otro cultivo, campaña o destino
                                </span>
                            </Link>
                            <Link
                                href="/certificaciones?nueva=1"
                                className="block rounded-lg p-3 hover:bg-emerald-50"
                            >
                                <strong>Preparar una certificación</strong>
                                <span className="mt-1 block text-sm text-slate-600">
                                    BPA, Orgánica y otras certificaciones
                                </span>
                            </Link>
                        </div>
                    </details>
                </header>
                <div className="flex flex-wrap items-center gap-3">
                    <div
                        className="flex rounded-xl bg-slate-100 p-1"
                        role="group"
                        aria-label="Mostrar rutas"
                    >
                        <button
                            onClick={() => setHistorial(false)}
                            aria-pressed={!historial}
                            className={`min-h-11 rounded-lg px-4 text-sm font-semibold ${!historial ? 'bg-white text-emerald-800 shadow-xs' : 'text-slate-600'}`}
                        >
                            En curso ({rutas.filter((r) => !r.archivada).length}
                            )
                        </button>
                        <button
                            onClick={() => setHistorial(true)}
                            aria-pressed={historial}
                            className={`min-h-11 rounded-lg px-4 text-sm font-semibold ${historial ? 'bg-white text-emerald-800 shadow-xs' : 'text-slate-600'}`}
                        >
                            Archivadas (
                            {rutas.filter((r) => r.archivada).length})
                        </button>
                    </div>
                    <label className="flex min-h-11 flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3">
                        <Search className="size-4 text-slate-500" />
                        <input
                            aria-label="Buscar por cultivo, predio o certificación"
                            placeholder="Buscar cultivo o certificación"
                            className="min-w-0 flex-1 bg-transparent py-2 outline-none"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                        />
                    </label>
                </div>
                {visibles.length ? (
                    <div className="grid gap-4 md:grid-cols-2">
                        {visibles.map((r) => (
                            <RutaCard
                                key={`${r.tipo}:${r.id}`}
                                ruta={r}
                                gestionar
                            />
                        ))}
                    </div>
                ) : (
                    <section className="rounded-2xl border border-slate-200 bg-white p-8 text-center">
                        <Sprout className="mx-auto mb-4 size-9 text-emerald-700" />
                        <h2 className="text-lg font-semibold">
                            {q
                                ? 'No encontramos esa ruta'
                                : historial
                                  ? 'Todavía no hay rutas archivadas'
                                  : 'Empieza con tu primer cultivo'}
                        </h2>
                        <p className="mt-2 text-sm text-slate-600">
                            {q
                                ? 'Prueba con el nombre del cultivo, predio o certificación.'
                                : historial
                                  ? 'Aquí podrás consultar procesos anteriores sin perder sus documentos.'
                                  : 'Puedes preparar varias rutas al mismo tiempo.'}
                        </p>
                        {!historial && !q && (
                            <Link
                                className={`${buttonClass} mt-5`}
                                href="/predio/crear"
                            >
                                Crear mi primera ruta
                            </Link>
                        )}
                    </section>
                )}
                <div className="flex flex-wrap gap-3">
                    <Link href="/certificaciones" className={secondaryClass}>
                        Gestionar certificaciones y organizaciones
                    </Link>
                    <Link href="/indicadores" className={secondaryClass}>
                        Ver avances y reportes
                    </Link>
                </div>
                <p className="text-xs text-slate-500">
                    El avance indica preparación documental. Las aprobaciones
                    corresponden a la autoridad o entidad certificadora.
                </p>
            </main>
        </>
    );
}
