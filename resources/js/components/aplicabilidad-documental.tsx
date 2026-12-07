import { useForm } from '@inertiajs/react';

export default function AplicabilidadDocumental({
    paso,
}: {
    paso: {
        id: number;
        nombre: string;
        documentos_esperados: { codigo: string; nombre: string }[];
        exclusiones?: Record<string, string> | null;
    };
}) {
    const formulario = useForm<{ exclusiones: Record<string, string> }>({
        exclusiones: paso.exclusiones ?? {},
    });
    const condicionales = paso.documentos_esperados.filter((d) =>
        d.codigo.includes('si_aplica'),
    );
    if (condicionales.length === 0) return null;
    return (
        <details className="rounded-lg border p-4">
            <summary className="cursor-pointer text-sm font-semibold">
                Documentos condicionales de {paso.nombre}
            </summary>
            <form
                className="mt-3 space-y-3"
                onSubmit={(e) => {
                    e.preventDefault();
                    formulario.patch(
                        `/certificaciones/pasos/${paso.id}/exclusiones`,
                        { preserveScroll: true },
                    );
                }}
            >
                {condicionales.map((d) => (
                    <div key={d.codigo}>
                        <label className="flex min-h-11 items-center gap-3 text-sm">
                            <input
                                type="checkbox"
                                checked={
                                    d.codigo in formulario.data.exclusiones
                                }
                                onChange={(e) => {
                                    const nuevos = {
                                        ...formulario.data.exclusiones,
                                    };
                                    if (e.target.checked) nuevos[d.codigo] = '';
                                    else delete nuevos[d.codigo];
                                    formulario.setData('exclusiones', nuevos);
                                }}
                            />
                            No aplica: {d.nombre}
                        </label>
                        {d.codigo in formulario.data.exclusiones && (
                            <label className="grid gap-1 text-sm">
                                Justificación (mínimo 10 caracteres)
                                <input
                                    className="min-h-11 rounded-lg border p-2"
                                    minLength={10}
                                    required
                                    maxLength={500}
                                    value={
                                        formulario.data.exclusiones[d.codigo]
                                    }
                                    onChange={(e) =>
                                        formulario.setData('exclusiones', {
                                            ...formulario.data.exclusiones,
                                            [d.codigo]: e.target.value,
                                        })
                                    }
                                />
                            </label>
                        )}
                    </div>
                ))}
                {Object.values(formulario.errors).map((e) => (
                    <p className="text-sm text-red-800" key={e}>
                        {e}
                    </p>
                ))}
                <button
                    className="min-h-11 rounded-lg bg-emerald-700 px-4 text-white"
                    disabled={formulario.processing}
                >
                    Guardar aplicabilidad
                </button>
            </form>
        </details>
    );
}
