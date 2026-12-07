import { useForm } from '@inertiajs/react';
import { useRef } from 'react';
import { formatosArchivo } from '@/components/selector-adjuntos';
import { buttonClass } from '@/components/gestion';
export default function AdjuntarSoporte({
    caso,
    revision,
    disponibles,
}: {
    caso: number;
    revision: number;
    disponibles: number;
}) {
    const input = useRef<HTMLInputElement>(null);
    const form = useForm({
        archivos: [] as File[],
        consentimiento: false,
        operacion: crypto.randomUUID(),
        revision,
    });
    return (
        <details
            id="adjuntar-archivos"
            className="rounded-xl border border-emerald-200 p-4"
        >
            <summary className="min-h-11 cursor-pointer font-semibold text-emerald-800">
                Adjuntar desde mi dispositivo
            </summary>
            <form
                className="space-y-3 pt-3"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.transform((d) => ({ ...d, revision }));
                    form.post(`/atencion/${caso}/adjuntos`, {
                        preserveScroll: true,
                        onSuccess: () => {
                            form.reset();
                            form.setData('operacion', crypto.randomUUID());
                            if (input.current) input.current.value = '';
                        },
                    });
                }}
            >
                <p className="text-sm text-slate-500">
                    Puedes añadir {disponibles} documento(s), de hasta 15 MB
                    cada uno.
                </p>
                <input
                    ref={input}
                    aria-label="Archivos para esta conversación"
                    className="block w-full min-w-0 text-sm"
                    type="file"
                    multiple
                    required
                    accept={formatosArchivo}
                    disabled={disponibles < 1}
                    onChange={(e) =>
                        form.setData(
                            'archivos',
                            Array.from(e.target.files ?? []),
                        )
                    }
                />
                <label className="flex items-start gap-2 text-sm">
                    <input
                        type="checkbox"
                        required
                        className="mt-1"
                        checked={form.data.consentimiento}
                        onChange={(e) =>
                            form.setData('consentimiento', e.target.checked)
                        }
                    />
                    <span>
                        Autorizo al asesor asignado a descargar estos
                        documentos.
                    </span>
                </label>
                {Object.entries(form.errors).map(([k, v]) => (
                    <p role="alert" key={k} className="text-sm text-red-700">
                        {v}
                    </p>
                ))}
                {form.progress && (
                    <p role="status">Subiendo: {form.progress.percentage}%</p>
                )}
                <button
                    disabled={
                        form.processing ||
                        disponibles < 1 ||
                        !form.data.archivos.length ||
                        form.data.archivos.length > disponibles
                    }
                    className={buttonClass}
                >
                    {form.processing ? 'Guardando…' : 'Adjuntar archivos'}
                </button>
            </form>
        </details>
    );
}
