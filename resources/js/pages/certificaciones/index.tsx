import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { ArrowLeft, Plus } from 'lucide-react';
import {
    Field,
    inputClass,
    buttonClass,
    secondaryClass,
} from '@/components/gestion';
type Cert = {
    id: number;
    nombre: string;
    estado: string;
    predio_nombre: string | null;
    cultivo?: string | null;
    campana?: string | null;
    archivada?: boolean;
    pasos_total: number;
    pasos_organizados: number;
    fecha_vencimiento: string | null;
};
type Organizacion = {
    id: number;
    nombre: string;
    tipo: string;
    ruc: string | null;
    cantidad_miembros: number | null;
    certificaciones: Cert[];
};
type Predio = {
    id: number;
    nombre_unidad: string;
    cultivo: string;
    variedad: string;
    campana?: string | null;
};
type Plantilla = {
    codigo: string;
    nombre: string;
    resumen: string;
    tipo: string;
};
const estados: Record<string, string> = {
    en_preparacion: 'En preparación',
    listo_para_auditoria: 'Lista para auditoría',
    en_auditoria: 'En auditoría',
    con_observaciones: 'Con observaciones',
    certificado: 'Certificada',
    vencido: 'Vencida',
};
export default function Certificaciones({
    organizaciones,
    predios,
    catalogo,
    nueva = false,
    predio_seleccionado,
}: {
    organizaciones: Organizacion[];
    predios: Predio[];
    catalogo: Plantilla[];
    nueva?: boolean;
    predio_seleccionado?: number | null;
}) {
    const [crear, setCrear] = useState(nueva);
    const certificacion = useForm({
        organizacion_productora_id: String(
            (
                organizaciones.find((o) => o.tipo === 'individual') ??
                organizaciones[0]
            )?.id ?? '',
        ),
        predio_id: String(predio_seleccionado ?? predios[0]?.id ?? ''),
        codigo: catalogo[0]?.codigo ?? '',
        exigida_por_comprador: false,
    });
    const organizacion = useForm({
        nombre: '',
        tipo: 'asociacion',
        ruc: '',
        representante_legal: '',
        cantidad_miembros: '',
    });
    const rutas = organizaciones.flatMap((o) =>
        o.certificaciones
            .filter((c) => !c.archivada)
            .map((c) => ({ ...c, organizacion: o.nombre })),
    );
    const plantilla = catalogo.find(
        (c) => c.codigo === certificacion.data.codigo,
    );
    return (
        <>
            <Head title="Certificaciones" />
            <main className="mx-auto max-w-5xl space-y-6 px-4 py-6 sm:p-8">
                <Link
                    className="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-emerald-800"
                    href="/mis-rutas"
                >
                    <ArrowLeft className="size-4" />
                    Mis rutas
                </Link>
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold sm:text-3xl">
                            Certificaciones
                        </h1>
                        <p className="mt-2 text-sm text-slate-600">
                            Prepara una o varias certificaciones para cada
                            cultivo.
                        </p>
                    </div>
                    <button
                        className={`${buttonClass} gap-2`}
                        onClick={() => setCrear(!crear)}
                    >
                        <Plus className="size-4" />
                        {crear ? 'Cerrar formulario' : 'Nueva certificación'}
                    </button>
                </header>
                {crear && (
                    <section className="rounded-2xl border border-emerald-200 bg-white p-5">
                        <form
                            className="space-y-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                certificacion.post('/certificaciones');
                            }}
                        >
                            <h2 className="text-lg font-bold">
                                ¿Qué certificación prepararás?
                            </h2>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Cultivo y campaña">
                                    <select
                                        className={inputClass}
                                        value={certificacion.data.predio_id}
                                        onChange={(e) =>
                                            certificacion.setData(
                                                'predio_id',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="">
                                            Certificación colectiva sin predio
                                            específico
                                        </option>
                                        {predios.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {[
                                                    p.cultivo,
                                                    p.variedad,
                                                    p.campana,
                                                    p.nombre_unidad,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field label="Certificación">
                                    <select
                                        className={inputClass}
                                        value={certificacion.data.codigo}
                                        onChange={(e) =>
                                            certificacion.setData(
                                                'codigo',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        {catalogo.map((c) => (
                                            <option
                                                key={c.codigo}
                                                value={c.codigo}
                                            >
                                                {c.nombre}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                            </div>
                            {plantilla && (
                                <p className="text-sm text-slate-600">
                                    {plantilla.resumen}
                                </p>
                            )}
                            <Field label="¿Para quién es la certificación?">
                                <select
                                    className={inputClass}
                                    value={
                                        certificacion.data
                                            .organizacion_productora_id
                                    }
                                    onChange={(e) =>
                                        certificacion.setData(
                                            'organizacion_productora_id',
                                            e.target.value,
                                        )
                                    }
                                >
                                    {organizaciones.map((o) => (
                                        <option key={o.id} value={o.id}>
                                            {o.tipo === 'individual'
                                                ? 'Mi producción individual'
                                                : o.nombre}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                            <label className="flex min-h-11 items-center gap-3 text-sm">
                                <input
                                    type="checkbox"
                                    checked={
                                        certificacion.data.exigida_por_comprador
                                    }
                                    onChange={(e) =>
                                        certificacion.setData(
                                            'exigida_por_comprador',
                                            e.target.checked,
                                        )
                                    }
                                />
                                Mi comprador solicita esta certificación
                            </label>
                            {Object.entries(certificacion.errors).map(
                                ([k, v]) => (
                                    <p
                                        role="alert"
                                        className="text-sm text-red-700"
                                        key={k}
                                    >
                                        {v}
                                    </p>
                                ),
                            )}
                            <button
                                className={buttonClass}
                                disabled={certificacion.processing}
                            >
                                {certificacion.processing
                                    ? 'Creando…'
                                    : 'Iniciar certificación'}
                            </button>
                            {!predios.length && (
                                <p className="text-sm">
                                    <Link
                                        className="font-semibold text-emerald-800 underline"
                                        href="/predio/crear"
                                    >
                                        Registrar un cultivo
                                    </Link>{' '}
                                    para asociarlo a esta certificación.
                                </p>
                            )}
                        </form>
                    </section>
                )}
                <section className="space-y-4">
                    <h2 className="text-lg font-bold">
                        En curso ({rutas.length})
                    </h2>
                    {rutas.length ? (
                        <div className="grid gap-4 md:grid-cols-2">
                            {rutas.map((c) => (
                                <article
                                    className="space-y-3 rounded-2xl border border-slate-200 bg-white p-5"
                                    key={c.id}
                                >
                                    <span className="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                        {estados[c.estado] ?? c.estado}
                                    </span>
                                    <h3 className="text-lg font-bold">
                                        {c.nombre}
                                    </h3>
                                    <p className="text-sm text-slate-600">
                                        {[
                                            c.cultivo,
                                            c.campana,
                                            c.predio_nombre,
                                            c.organizacion,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                    <p className="text-sm">
                                        {c.pasos_organizados} de {c.pasos_total}{' '}
                                        pasos organizados
                                        {c.fecha_vencimiento
                                            ? ` · Vence ${c.fecha_vencimiento}`
                                            : ''}
                                    </p>
                                    <Link
                                        className={buttonClass}
                                        href={`/certificaciones/${c.id}`}
                                    >
                                        Continuar
                                    </Link>
                                </article>
                            ))}
                        </div>
                    ) : (
                        <div className="rounded-2xl border border-slate-200 bg-white p-6">
                            <p className="text-sm text-slate-600">
                                Todavía no tienes certificaciones en curso.
                            </p>
                            <button
                                className={`${buttonClass} mt-4`}
                                onClick={() => setCrear(true)}
                            >
                                Preparar mi primera certificación
                            </button>
                        </div>
                    )}
                </section>
                <details className="rounded-2xl border border-slate-200 bg-white p-5">
                    <summary className="min-h-11 cursor-pointer font-semibold text-slate-600">
                        Asociaciones y cooperativas
                    </summary>
                    <div className="space-y-4 pt-4">
                        {organizaciones
                            .filter((o) => o.tipo !== 'individual')
                            .map((o) => (
                                <div
                                    className="rounded-xl border border-slate-200 p-3 text-sm"
                                    key={o.id}
                                >
                                    <strong>{o.nombre}</strong>
                                    <p className="mt-1 text-slate-500">
                                        {o.tipo}
                                        {o.ruc ? ` · RUC ${o.ruc}` : ''}
                                        {o.cantidad_miembros
                                            ? ` · ${o.cantidad_miembros} integrantes`
                                            : ''}
                                    </p>
                                </div>
                            ))}
                        <details>
                            <summary className="min-h-11 cursor-pointer py-3 text-sm font-semibold text-emerald-800">
                                Registrar organización
                            </summary>
                            <form
                                className="grid gap-4 pt-3 sm:grid-cols-2"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    organizacion.post(
                                        '/certificaciones/organizaciones',
                                        {
                                            preserveScroll: true,
                                            onSuccess: () =>
                                                organizacion.reset(),
                                        },
                                    );
                                }}
                            >
                                <Field label="Nombre">
                                    <input
                                        required
                                        className={inputClass}
                                        value={organizacion.data.nombre}
                                        onChange={(e) =>
                                            organizacion.setData(
                                                'nombre',
                                                e.target.value,
                                            )
                                        }
                                        maxLength={255}
                                    />
                                </Field>
                                <Field label="Tipo">
                                    <select
                                        className={inputClass}
                                        value={organizacion.data.tipo}
                                        onChange={(e) =>
                                            organizacion.setData(
                                                'tipo',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="asociacion">
                                            Asociación
                                        </option>
                                        <option value="cooperativa">
                                            Cooperativa
                                        </option>
                                    </select>
                                </Field>
                                <Field label="RUC (opcional)">
                                    <input
                                        className={inputClass}
                                        maxLength={11}
                                        value={organizacion.data.ruc}
                                        onChange={(e) =>
                                            organizacion.setData(
                                                'ruc',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field label="Representante legal (opcional)">
                                    <input
                                        className={inputClass}
                                        value={
                                            organizacion.data
                                                .representante_legal
                                        }
                                        onChange={(e) =>
                                            organizacion.setData(
                                                'representante_legal',
                                                e.target.value,
                                            )
                                        }
                                        maxLength={255}
                                    />
                                </Field>
                                <Field label="Cantidad de integrantes (opcional)">
                                    <input
                                        className={inputClass}
                                        type="number"
                                        min={2}
                                        value={
                                            organizacion.data.cantidad_miembros
                                        }
                                        onChange={(e) =>
                                            organizacion.setData(
                                                'cantidad_miembros',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                {Object.entries(organizacion.errors).map(
                                    ([k, v]) => (
                                        <p
                                            role="alert"
                                            className="text-sm text-red-700"
                                            key={k}
                                        >
                                            {v}
                                        </p>
                                    ),
                                )}
                                <button
                                    className={buttonClass}
                                    disabled={organizacion.processing}
                                >
                                    Guardar organización
                                </button>
                            </form>
                        </details>
                        <Link className={secondaryClass} href="/organizaciones">
                            Gestionar integrantes y permisos
                        </Link>
                    </div>
                </details>
                <p className="text-xs text-slate-500">
                    El avance refleja evidencias organizadas. La certificación y
                    su aprobación corresponden a la entidad competente.
                </p>
            </main>
        </>
    );
}
