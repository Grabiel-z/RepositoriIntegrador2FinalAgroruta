import { useForm } from '@inertiajs/react';

export default function VigenciaCertificacion({
    certificacion,
}: {
    certificacion: {
        id: number;
        entidad_certificadora: string | null;
        numero_certificado: string | null;
        fecha_emision: string | null;
        fecha_vencimiento: string | null;
    };
}) {
    const formulario = useForm({
        entidad_certificadora: certificacion.entidad_certificadora ?? '',
        numero_certificado: certificacion.numero_certificado ?? '',
        fecha_emision: certificacion.fecha_emision ?? '',
        fecha_vencimiento: certificacion.fecha_vencimiento ?? '',
    });
    return (
        <details className="rounded-xl border bg-white p-5">
            <summary className="cursor-pointer font-bold">
                Registrar datos y vigencia del certificado
            </summary>
            <form
                className="mt-4 grid gap-4 sm:grid-cols-2"
                onSubmit={(e) => {
                    e.preventDefault();
                    formulario.patch(
                        `/certificaciones/${certificacion.id}/vigencia`,
                        { preserveScroll: true },
                    );
                }}
            >
                {(
                    [
                        'entidad_certificadora',
                        'numero_certificado',
                        'fecha_emision',
                        'fecha_vencimiento',
                    ] as const
                ).map((campo) => (
                    <label className="grid gap-1 text-sm" key={campo}>
                        {
                            {
                                entidad_certificadora: 'Entidad emisora',
                                numero_certificado: 'Número de certificado',
                                fecha_emision: 'Fecha de emisión',
                                fecha_vencimiento: 'Fecha de vencimiento',
                            }[campo]
                        }
                        <input
                            className="min-h-11 rounded-lg border p-2"
                            type={campo.startsWith('fecha') ? 'date' : 'text'}
                            value={formulario.data[campo]}
                            onChange={(e) =>
                                formulario.setData(campo, e.target.value)
                            }
                        />
                    </label>
                ))}
                <p className="text-sm text-slate-600 sm:col-span-2">
                    Registra las fechas del documento emitido por la entidad.
                    Guardarlas no acredita su validación oficial.
                </p>
                {Object.values(formulario.errors).map((e) => (
                    <p key={e} className="text-sm text-red-800">
                        {e}
                    </p>
                ))}
                <button
                    className="min-h-11 rounded-lg bg-emerald-700 px-4 text-white"
                    disabled={formulario.processing}
                >
                    Guardar vigencia
                </button>
            </form>
        </details>
    );
}
