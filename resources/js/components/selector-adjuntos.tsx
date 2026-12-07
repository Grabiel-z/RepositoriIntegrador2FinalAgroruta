import { useState } from 'react';
import { Paperclip, X } from 'lucide-react';
import type { ArchivoDisponible } from '@/types/soporte';
import { inputClass } from '@/components/gestion';
export const formatosArchivo =
    '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv,.txt,.json,.geojson,.kml,.kmz';
export default function SelectorAdjuntos({
    archivos,
    seleccionados,
    nuevos,
    onSeleccion,
    onNuevos,
    predioId,
    limite = 3,
}: {
    archivos: ArchivoDisponible[];
    seleccionados: string[];
    nuevos: File[];
    onSeleccion: (v: string[]) => void;
    onNuevos: (v: File[]) => void;
    predioId?: number | null;
    limite?: number;
}) {
    const [q, setQ] = useState('');
    const [todos, setTodos] = useState(false);
    const [error, setError] = useState('');
    const cantidad = seleccionados.length + nuevos.length;
    const disponibles = archivos.filter(
        (a) =>
            (todos ||
                !predioId ||
                a.predio_id === predioId ||
                seleccionados.includes(a.referencia)) &&
            `${a.nombre} ${a.origen}`.toLowerCase().includes(q.toLowerCase()),
    );
    return (
        <fieldset className="space-y-3">
            <legend className="mb-2 flex items-center gap-2 font-semibold">
                <Paperclip className="size-4 text-emerald-700" />
                Adjuntos (opcional)
            </legend>
            <p className="text-sm text-slate-500">
                {cantidad} de {limite} documentos · máximo 15 MB por archivo
            </p>
            <label className="block rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                <span className="mb-2 block text-sm font-semibold">
                    Adjuntar desde mi dispositivo
                </span>
                <input
                    aria-label="Adjuntar desde mi dispositivo"
                    type="file"
                    multiple
                    accept={formatosArchivo}
                    disabled={cantidad >= limite}
                    className="block w-full min-w-0 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-100 file:p-2 file:text-emerald-900"
                    onChange={(e) => {
                        const f = Array.from(e.target.files ?? []);
                        if (f.length + cantidad > limite)
                            setError(
                                `Puedes adjuntar hasta ${limite} documentos en total.`,
                            );
                        else if (f.some((a) => a.size > 15 * 1024 * 1024))
                            setError(
                                'Cada archivo debe pesar como máximo 15 MB.',
                            );
                        else {
                            setError('');
                            onNuevos([...nuevos, ...f]);
                        }
                        e.target.value = '';
                    }}
                />
            </label>
            {error && (
                <p role="alert" className="text-sm text-red-700">
                    {error}
                </p>
            )}
            {nuevos.map((f, i) => (
                <div
                    key={`${f.name}:${i}`}
                    className="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2"
                >
                    <span className="min-w-0 flex-1 text-sm break-words">
                        {f.name}
                    </span>
                    <button
                        type="button"
                        aria-label={`Quitar ${f.name}`}
                        className="inline-flex size-11 items-center justify-center"
                        onClick={() =>
                            onNuevos(nuevos.filter((_, j) => j !== i))
                        }
                    >
                        <X className="size-4" />
                    </button>
                </div>
            ))}
            <details>
                <summary className="min-h-11 cursor-pointer py-3 text-sm font-semibold text-emerald-800">
                    Elegir de mis archivos ({seleccionados.length}{' '}
                    seleccionados)
                </summary>
                <div className="space-y-3 rounded-xl border border-slate-200 bg-white p-3">
                    <input
                        aria-label="Buscar archivo propio"
                        className={inputClass}
                        placeholder="Buscar por nombre o ruta"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                    />
                    {!!predioId && (
                        <label className="flex min-h-11 items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={todos}
                                onChange={(e) => setTodos(e.target.checked)}
                            />
                            Mostrar también archivos de mis otras rutas
                        </label>
                    )}
                    <div className="max-h-72 space-y-1 overflow-y-auto">
                        {!disponibles.length && (
                            <p className="p-2 text-sm text-slate-500">
                                No hay archivos con esta selección. Puedes
                                adjuntar desde tu dispositivo.
                            </p>
                        )}
                        {disponibles.map((a) => (
                            <label
                                key={a.referencia}
                                className="flex min-h-12 items-start gap-3 rounded-lg p-2 hover:bg-slate-50"
                            >
                                <input
                                    type="checkbox"
                                    className="mt-1"
                                    checked={seleccionados.includes(
                                        a.referencia,
                                    )}
                                    disabled={
                                        !seleccionados.includes(a.referencia) &&
                                        cantidad >= limite
                                    }
                                    onChange={(e) =>
                                        onSeleccion(
                                            e.target.checked
                                                ? [
                                                      ...seleccionados,
                                                      a.referencia,
                                                  ]
                                                : seleccionados.filter(
                                                      (v) => v !== a.referencia,
                                                  ),
                                        )
                                    }
                                />
                                <span className="min-w-0 text-sm break-words">
                                    {a.nombre}
                                    <span className="mt-0.5 block text-xs text-slate-500">
                                        {a.origen}
                                    </span>
                                </span>
                            </label>
                        ))}
                    </div>
                </div>
            </details>
        </fieldset>
    );
}
