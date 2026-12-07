import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import {
    Workspace,
    Section,
    Field,
    Pagination,
    inputClass,
    buttonClass,
    secondaryClass,
} from '@/components/gestion';
import { index, store, show } from '@/routes/administracion/catalogo';
import { edit } from '@/routes/administracion/catalogo/versiones';
import type { Catalogo, Pagina } from '@/types/soporte';
export default function CatalogoPage({
    catalogo,
    filtros,
}: {
    catalogo: Pagina<Catalogo>;
    filtros: { q?: string };
}) {
    const form = useForm({ codigo: '', nombre: '', categoria: 'legal' });
    const [q, setQ] = useState(filtros.q ?? '');
    return (
        <Workspace
            title="Catálogo de requisitos"
            description="Mantén el alcance del MVP y publica cambios como nuevas versiones."
        >
            <Section title="Crear requisito">
                <form
                    className="grid gap-3 sm:grid-cols-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(store.url());
                    }}
                >
                    <Field label="Código único">
                        <input
                            className={inputClass}
                            required
                            pattern="[A-Z0-9_-]+"
                            maxLength={80}
                            value={form.data.codigo}
                            onChange={(e) =>
                                form.setData(
                                    'codigo',
                                    e.target.value.toUpperCase(),
                                )
                            }
                        />
                    </Field>
                    <Field label="Nombre">
                        <input
                            className={inputClass}
                            required
                            maxLength={255}
                            value={form.data.nombre}
                            onChange={(e) =>
                                form.setData('nombre', e.target.value)
                            }
                        />
                    </Field>
                    <Field label="Categoría">
                        <select
                            className={inputClass}
                            value={form.data.categoria}
                            onChange={(e) =>
                                form.setData('categoria', e.target.value)
                            }
                        >
                            <option value="legal">Legal</option>
                            <option value="destino">Mercado destino</option>
                            <option value="comercial">Comercial</option>
                        </select>
                    </Field>
                    <button className={buttonClass} disabled={form.processing}>
                        Crear y preparar versión
                    </button>
                </form>
            </Section>
            <Section title="Requisitos disponibles">
                <form
                    className="mb-4 flex gap-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(index.url(), { q }, { preserveState: true });
                    }}
                >
                    <input
                        aria-label="Buscar requisito por código o nombre"
                        className={inputClass}
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                    />
                    <button className={buttonClass}>Buscar</button>
                </form>
                {catalogo.data.map((req) => (
                    <article
                        className="space-y-3 border-b border-slate-200 py-4"
                        key={req.id}
                    >
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 className="font-bold">{req.nombre}</h2>
                                <p className="text-sm text-slate-600">
                                    {req.codigo} · {req.categoria}
                                </p>
                            </div>
                            <Link
                                className={secondaryClass}
                                href={show(req.id)}
                            >
                                Nueva versión
                            </Link>
                        </div>
                        <div className="flex flex-wrap gap-3">
                            {req.versiones.map((version) => (
                                <Link
                                    className="rounded-lg border border-slate-200 px-3 py-2 text-sm text-emerald-800"
                                    key={version.id}
                                    href={edit({
                                        requisito: req.id,
                                        version: version.id,
                                    })}
                                >
                                    {version.version} ·{' '}
                                    {version.estado_catalogo.replaceAll(
                                        '_',
                                        ' ',
                                    )}
                                </Link>
                            ))}
                        </div>
                    </article>
                ))}
                {catalogo.data.length === 0 && (
                    <p>No hay requisitos con esta búsqueda.</p>
                )}
                <Pagination pagina={catalogo} />
            </Section>
        </Workspace>
    );
}
