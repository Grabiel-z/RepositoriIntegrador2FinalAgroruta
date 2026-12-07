import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

type Miembro = {
    id: number;
    name: string;
    email: string;
    estado: string;
    funcion: string;
};
type Organizacion = {
    id: number;
    nombre: string;
    tipo: string;
    miembros: Miembro[];
    predios: { id: number; nombre_unidad: string; documentos: boolean }[];
};
type Invitacion = {
    id: number;
    nombre: string;
    estado: string;
    organizacion_id: number;
};
const campo = 'min-h-11 rounded-lg border border-slate-300 bg-white p-2';
const boton =
    'min-h-11 rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white disabled:opacity-50';

function Administrar({ org }: { org: Organizacion }) {
    const formulario = useForm({ email: '' });
    return (
        <article className="space-y-4 rounded-xl border bg-white p-5">
            <h2 className="text-lg font-bold">{org.nombre}</h2>
            <form
                className="flex flex-wrap gap-3"
                onSubmit={(e) => {
                    e.preventDefault();
                    formulario.post(`/organizaciones/${org.id}/miembros`, {
                        preserveScroll: true,
                        onSuccess: () => formulario.reset(),
                    });
                }}
            >
                <label className="grid gap-1 text-sm">
                    Correo del agricultor registrado
                    <input
                        className={campo}
                        type="email"
                        required
                        value={formulario.data.email}
                        onChange={(e) =>
                            formulario.setData('email', e.target.value)
                        }
                    />
                </label>
                <button className={boton} disabled={formulario.processing}>
                    Invitar asociado
                </button>
                <p className="w-full text-sm text-red-800">
                    {formulario.errors.email}
                </p>
            </form>
            <p className="text-sm text-slate-600">
                La invitación requiere aceptación del agricultor y selección de
                los predios que comparte.
            </p>
            <ul className="divide-y">
                {org.miembros.map((m) => (
                    <li
                        key={m.id}
                        className="flex flex-wrap justify-between gap-2 py-3"
                    >
                        <span>
                            {m.name} — {m.estado}
                        </span>
                        {m.funcion !== 'responsable' &&
                            m.estado !== 'revocado' && (
                                <button
                                    className="text-red-800 underline"
                                    onClick={() =>
                                        router.patch(
                                            `/organizaciones/miembros/${m.id}`,
                                            { accion: 'revocar' },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Revocar acceso
                                </button>
                            )}
                    </li>
                ))}
            </ul>
            <h3 className="font-semibold">Predios compartidos</h3>
            {org.predios.map((p) => (
                <p key={p.id} className="text-sm">
                    {p.nombre_unidad} ·{' '}
                    {p.documentos
                        ? 'Incluye metadatos documentales'
                        : 'Solo indicadores'}
                </p>
            ))}
        </article>
    );
}

function Consentimiento({
    invitacion,
    predios,
}: {
    invitacion: Invitacion;
    predios: { id: number; nombre_unidad: string }[];
}) {
    const [seleccion, setSeleccion] = useState<number[]>([]);
    const [documentos, setDocumentos] = useState(false);
    const [confirmo, setConfirmo] = useState(false);
    return (
        <article className="space-y-3 rounded-xl border bg-white p-5">
            <h3 className="font-bold">
                {invitacion.nombre} · {invitacion.estado}
            </h3>
            {invitacion.estado !== 'revocado' && (
                <>
                    <p className="text-sm">
                        Elige los predios que quieres compartir. Guardar
                        reemplaza la selección anterior.
                    </p>
                    {predios.map((p) => (
                        <label
                            key={p.id}
                            className="flex min-h-11 items-center gap-3"
                        >
                            <input
                                type="checkbox"
                                checked={seleccion.includes(p.id)}
                                onChange={(e) =>
                                    setSeleccion((prev) =>
                                        e.target.checked
                                            ? [...prev, p.id]
                                            : prev.filter((id) => id !== p.id),
                                    )
                                }
                            />
                            {p.nombre_unidad}
                        </label>
                    ))}
                    <label className="flex min-h-11 items-center gap-3">
                        <input
                            type="checkbox"
                            checked={documentos}
                            onChange={(e) => setDocumentos(e.target.checked)}
                        />
                        Compartir también metadatos de evidencias en reportes
                    </label>
                    <label className="flex min-h-11 items-center gap-3">
                        <input
                            type="checkbox"
                            checked={confirmo}
                            onChange={(e) => setConfirmo(e.target.checked)}
                        />
                        Autorizo a la organización a consultar esta información
                    </label>
                    <div className="flex flex-wrap gap-3">
                        <button
                            className={boton}
                            disabled={!confirmo}
                            onClick={() =>
                                router.patch(
                                    `/organizaciones/miembros/${invitacion.id}`,
                                    {
                                        accion: 'aceptar',
                                        predios: seleccion,
                                        documentos,
                                    },
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Aceptar y guardar permisos
                        </button>
                        <button
                            className="text-red-800 underline"
                            onClick={() =>
                                router.patch(
                                    `/organizaciones/miembros/${invitacion.id}`,
                                    { accion: 'revocar' },
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Revocar o rechazar
                        </button>
                    </div>
                </>
            )}
        </article>
    );
}

export default function Organizaciones({
    organizaciones,
    invitaciones,
    predios,
}: {
    organizaciones: Organizacion[];
    invitaciones: Invitacion[];
    predios: { id: number; nombre_unidad: string }[];
}) {
    const crear = useForm({ nombre: '', tipo: 'cooperativa', ruc: '' });
    return (
        <>
            <Head title="Organizaciones y permisos" />
            <main className="mx-auto w-full max-w-5xl space-y-6 p-4 text-slate-900 sm:p-8">
                <h1 className="text-2xl font-bold">
                    Organizaciones y permisos
                </h1>
                <form
                    className="grid gap-3 rounded-xl border bg-white p-5 sm:grid-cols-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        crear.post('/certificaciones/organizaciones', {
                            onSuccess: () => crear.reset(),
                        });
                    }}
                >
                    <h2 className="font-bold sm:col-span-2">
                        Registrar organización
                    </h2>
                    <label className="grid gap-1">
                        Nombre
                        <input
                            required
                            className={campo}
                            value={crear.data.nombre}
                            onChange={(e) =>
                                crear.setData('nombre', e.target.value)
                            }
                        />
                    </label>
                    <label className="grid gap-1">
                        Tipo
                        <select
                            className={campo}
                            value={crear.data.tipo}
                            onChange={(e) =>
                                crear.setData('tipo', e.target.value)
                            }
                        >
                            <option value="cooperativa">Cooperativa</option>
                            <option value="asociacion">Asociación</option>
                        </select>
                    </label>
                    <label className="grid gap-1">
                        RUC opcional
                        <input
                            className={campo}
                            maxLength={11}
                            value={crear.data.ruc}
                            onChange={(e) =>
                                crear.setData('ruc', e.target.value)
                            }
                        />
                    </label>
                    <button className={boton} disabled={crear.processing}>
                        Crear organización
                    </button>
                    {Object.values(crear.errors).map((e) => (
                        <p className="text-sm text-red-800" key={e}>
                            {e}
                        </p>
                    ))}
                </form>
                <section className="space-y-4">
                    <h2 className="text-xl font-bold">
                        Organizaciones que administras
                    </h2>
                    {organizaciones.map((org) => (
                        <Administrar key={org.id} org={org} />
                    ))}
                </section>
                <section className="space-y-4">
                    <h2 className="text-xl font-bold">
                        Invitaciones y datos compartidos
                    </h2>
                    {invitaciones.map((i) => (
                        <Consentimiento
                            key={i.id}
                            invitacion={i}
                            predios={predios}
                        />
                    ))}
                    {invitaciones.length === 0 && (
                        <p>No tienes invitaciones.</p>
                    )}
                </section>
            </main>
        </>
    );
}
