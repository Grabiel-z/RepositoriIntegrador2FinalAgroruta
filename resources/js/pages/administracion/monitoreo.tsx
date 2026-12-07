import { Head, router } from '@inertiajs/react';
import { useEffect } from 'react';
type Informe = {
    id: string;
    tipo: string;
    estado: string;
    inicio: string;
    fin: string;
    duracion_segundos: number;
    total: number;
    correctas: number;
    fallidas: number;
    omitidas: number;
    cpu_segundos: number | null;
    memoria_pico_bytes: number | null;
    peticiones: { total: number; p95_ms: number | null };
};
export default function Monitoreo({
    informes,
    grafana,
}: {
    informes: Informe[];
    grafana: string;
}) {
    useEffect(() => {
        const interval = window.setInterval(() => {
            if (!document.hidden) router.reload({ only: ['informes'] });
        }, 5000);
        return () => window.clearInterval(interval);
    }, []);
    return (
        <>
            <Head title="Monitoreo y pruebas" />
            <main className="mx-auto w-full max-w-7xl space-y-6 p-4 text-slate-900 sm:p-8">
                <header>
                    <h1 className="text-2xl font-bold">Monitoreo y pruebas</h1>
                    <p className="mt-2 text-sm text-slate-600">
                        Consumo de recursos, peticiones y resultados con
                        historial. Esta página se actualiza cada cinco segundos.
                    </p>
                </header>
                <section className="space-y-3 rounded-xl border bg-white p-5">
                    <h2 className="text-lg font-semibold">
                        Ver la actividad en tiempo real
                    </h2>
                    <p className="text-sm">
                        Grafana muestra CPU, memoria, red, peticiones, tiempos
                        de respuesta y pruebas en ejecución. Usa el
                        identificador de una ejecución para encontrar sus
                        registros.
                    </p>
                    <a
                        href={`${grafana}/d/agroruta-monitoreo`}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex min-h-11 items-center rounded-lg bg-emerald-700 px-4 font-semibold text-white"
                    >
                        Abrir panel de monitoreo
                    </a>
                    <p className="text-xs text-slate-600">
                        Métricas y registros: 30 días. Reportes: 90 días. Los
                        registros no contienen contraseñas, cuerpos de
                        peticiones ni contenido SQL.
                    </p>
                </section>
                <section>
                    <h2 className="mb-3 text-xl font-semibold">
                        Historial de ejecuciones
                    </h2>
                    {informes.length === 0 && (
                        <p>
                            No hay ejecuciones archivadas. Ejecuta las pruebas
                            dentro de Docker para registrarlas automáticamente.
                        </p>
                    )}
                    <div className="space-y-4">
                        {informes.map((r) => (
                            <article
                                key={r.id}
                                className="space-y-3 rounded-xl border bg-white p-5"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h3 className="font-bold">
                                        {r.tipo === 'k6'
                                            ? 'Prueba de carga'
                                            : 'Pruebas unitarias e integración'}{' '}
                                        ·{' '}
                                        {r.estado === 'passed'
                                            ? 'Aprobada'
                                            : 'Con fallos'}
                                    </h3>
                                    <time className="text-sm">
                                        {new Date(r.inicio).toLocaleString(
                                            'es-PE',
                                            { timeZone: 'America/Lima' },
                                        )}
                                    </time>
                                </div>
                                <p className="text-xs break-all text-slate-500">
                                    Ejecución: {r.id}
                                </p>
                                <div className="grid gap-3 text-sm sm:grid-cols-3">
                                    <p>
                                        <strong>
                                            {r.correctas} / {r.total}
                                        </strong>{' '}
                                        casos aprobados · {r.fallidas} fallidas
                                        · {r.omitidas} omitidas
                                    </p>
                                    <p>
                                        {r.duracion_segundos.toFixed(2)}{' '}
                                        segundos · {r.peticiones.total}{' '}
                                        peticiones
                                    </p>
                                    <p>
                                        {r.memoria_pico_bytes !== null
                                            ? `${(r.memoria_pico_bytes / 1048576).toFixed(1)} MiB de pico del proceso`
                                            : 'Consumo de contenedores en Grafana'}{' '}
                                        ·{' '}
                                        {r.cpu_segundos !== null
                                            ? `${r.cpu_segundos.toFixed(2)} s de CPU`
                                            : 'Carga externa'}
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-4 text-sm font-semibold text-emerald-800">
                                    {[
                                        'pdf',
                                        'csv',
                                        'json',
                                        ...(r.tipo === 'phpunit'
                                            ? ['xml', 'md']
                                            : []),
                                    ].map((format) => (
                                        <a
                                            key={format}
                                            className="underline"
                                            href={`/administracion/monitoreo/reportes/${r.id}/${format}`}
                                        >
                                            Descargar {format.toUpperCase()}
                                        </a>
                                    ))}
                                    <a
                                        className="underline"
                                        href={`${grafana}/d/agroruta-monitoreo?var-run=${r.id}&from=${new Date(r.inicio).getTime() - 10000}&to=${new Date(r.fin).getTime() + 10000}`}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        Ver esta ejecución en Grafana
                                    </a>
                                </div>
                            </article>
                        ))}
                    </div>
                </section>
            </main>
        </>
    );
}
