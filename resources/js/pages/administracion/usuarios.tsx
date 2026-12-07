import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import {
    Workspace,
    Section,
    Field,
    Pagination,
    fecha,
    inputClass,
    buttonClass,
    secondaryClass,
} from '@/components/gestion';
import {
    index,
    store,
    update,
    invitar,
} from '@/routes/administracion/usuarios';
import type { Pagina, UsuarioEquipo } from '@/types/soporte';
function Cuenta({ usuario }: { usuario: UsuarioEquipo }) {
    const form = useForm({
        rol: usuario.rol === 'agricultor' ? null : usuario.rol,
        estado_cuenta: usuario.estado_cuenta,
        motivo: '',
        current_password: '',
    });
    return (
        <article className="rounded-lg border border-slate-200 p-4">
            <div className="flex flex-wrap justify-between gap-3">
                <div>
                    <h3 className="font-bold">{usuario.name}</h3>
                    <p className="text-sm break-all text-slate-600">
                        {usuario.email}
                    </p>
                </div>
                <p className="text-sm">
                    {usuario.rol} · {usuario.estado_cuenta.replaceAll('_', ' ')}
                </p>
            </div>
            <p className="mt-2 text-sm text-slate-600">
                Solicitudes: {usuario.solicitudes_soporte_count} · Casos
                asignados: {usuario.casos_asignados_count}
            </p>
            <p className="mt-1 text-sm text-slate-600">
                Última actividad en casos: {ultimaActividad(usuario)}
            </p>
            <details className="mt-3">
                <summary className="cursor-pointer py-2 font-semibold text-emerald-800">
                    Administrar cuenta
                </summary>
                <p className="mt-3 text-sm text-amber-900">
                    Si suspendes al asesor o cambias su rol, se devolverán{' '}
                    {usuario.abiertos_count} casos abiertos a la cola y se
                    retirará su acceso a documentos.
                </p>
                <form
                    className="mt-3 grid gap-4 sm:grid-cols-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.transform((datos) => ({
                            ...datos,
                            estado_cuenta:
                                datos.estado_cuenta === 'pendiente_activacion'
                                    ? null
                                    : datos.estado_cuenta,
                        }));
                        form.patch(update.url(usuario.id), {
                            preserveScroll: true,
                            onSuccess: () =>
                                form.setData('current_password', ''),
                        });
                    }}
                >
                    {usuario.rol !== 'agricultor' && (
                        <Field label="Rol del equipo">
                            <select
                                className={inputClass}
                                value={form.data.rol ?? ''}
                                onChange={(e) =>
                                    form.setData(
                                        'rol',
                                        e.target.value as
                                            | 'asesor'
                                            | 'administrador',
                                    )
                                }
                            >
                                <option value="asesor">
                                    Asesor de soporte
                                </option>
                                <option value="administrador">
                                    Administrador
                                </option>
                            </select>
                        </Field>
                    )}
                    <Field label="Estado">
                        <select
                            className={inputClass}
                            value={form.data.estado_cuenta}
                            onChange={(e) =>
                                form.setData('estado_cuenta', e.target.value)
                            }
                        >
                            {usuario.estado_cuenta ===
                                'pendiente_activacion' && (
                                <option value="pendiente_activacion">
                                    Pendiente de activación
                                </option>
                            )}
                            <option value="activo">Activo</option>
                            <option value="suspendido">Suspendido</option>
                        </select>
                    </Field>
                    <Field label="Motivo del cambio">
                        <input
                            className={inputClass}
                            value={form.data.motivo}
                            required
                            minLength={5}
                            maxLength={255}
                            onChange={(e) =>
                                form.setData('motivo', e.target.value)
                            }
                        />
                    </Field>
                    <Field label="Tu contraseña para confirmar">
                        <input
                            className={inputClass}
                            type="password"
                            autoComplete="current-password"
                            required
                            value={form.data.current_password}
                            onChange={(e) =>
                                form.setData('current_password', e.target.value)
                            }
                        />
                    </Field>
                    <div className="flex flex-wrap gap-3">
                        <button
                            className={buttonClass}
                            disabled={form.processing}
                        >
                            Guardar cambios
                        </button>
                        {usuario.estado_cuenta === 'pendiente_activacion' && (
                            <button
                                type="button"
                                className={secondaryClass}
                                disabled={form.processing}
                                onClick={() =>
                                    form.post(invitar.url(usuario.id), {
                                        preserveScroll: true,
                                    })
                                }
                            >
                                Reenviar activación
                            </button>
                        )}
                    </div>
                </form>
                <p className="mt-3 text-sm text-slate-500">
                    Alta: {fecha(usuario.created_at)}. Suspender al asesor
                    devuelve sus casos abiertos a la cola.
                </p>
            </details>
        </article>
    );
}
export default function Usuarios({
    usuarios,
    filtros,
    resumen,
    correo_real,
}: {
    usuarios: Pagina<UsuarioEquipo>;
    filtros: { q?: string; rol?: string; estado?: string; actividad?: string };
    resumen: {
        activas: number;
        pendientes: number;
        suspendidas: number;
        inactivas_30: number;
    };
    correo_real: boolean;
}) {
    const form = useForm({
        name: '',
        email: '',
        rol: 'asesor',
        current_password: '',
    });
    const [q, setQ] = useState(filtros.q ?? '');
    const [rol, setRol] = useState(filtros.rol ?? '');
    const [estado, setEstado] = useState(filtros.estado ?? '');
    const [actividad, setActividad] = useState(filtros.actividad ?? '');
    return (
        <Workspace
            title="Usuarios y equipo"
            description="Gestiona cuentas y permisos sin abrir expedientes privados."
        >
            {!correo_real && (
                <p role="status" className="rounded-lg bg-amber-50 p-4">
                    El envío real de correo todavía no está configurado. Las
                    nuevas cuentas no recibirán su enlace hasta configurar el
                    correo.
                </p>
            )}
            <Section title="Resumen de cuentas">
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <SummaryCard label="Activas" value={resumen.activas} tone="emerald" />
                    <SummaryCard label="Pendientes de activación" value={resumen.pendientes} tone="amber" />
                    <SummaryCard label="Suspendidas" value={resumen.suspendidas} tone="slate" />
                    <SummaryCard label="Sin actividad en 30 días" value={resumen.inactivas_30} tone="violet" />
                </div>
                <p className="text-xs text-slate-600">
                    La actividad se calcula con solicitudes creadas o casos atendidos; no representa inicios de sesión.
                </p>
            </Section>
            <Section title="Crear cuenta del equipo">
                <form
                    className="grid gap-4 sm:grid-cols-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.post(store.url(), {
                            onSuccess: () => form.reset(),
                        });
                    }}
                >
                    <Field label="Nombre">
                        <input
                            className={inputClass}
                            required
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                    </Field>
                    <Field label="Correo">
                        <input
                            className={inputClass}
                            type="email"
                            autoComplete="email"
                            required
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                    </Field>
                    <Field label="Rol">
                        <select
                            className={inputClass}
                            value={form.data.rol}
                            onChange={(e) =>
                                form.setData('rol', e.target.value)
                            }
                        >
                            <option value="asesor">Asesor de soporte</option>
                            <option value="administrador">Administrador</option>
                        </select>
                    </Field>
                    <Field label="Tu contraseña para confirmar">
                        <input
                            type="password"
                            autoComplete="current-password"
                            className={inputClass}
                            required
                            value={form.data.current_password}
                            onChange={(e) =>
                                form.setData('current_password', e.target.value)
                            }
                        />
                    </Field>
                    <button className={buttonClass} disabled={form.processing}>
                        {form.processing
                            ? 'Creando…'
                            : 'Crear y solicitar activación'}
                    </button>
                </form>
            </Section>
            <Section title="Cuentas">
                <form
                    className="mb-4 flex flex-wrap items-end gap-3"
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            index.url(),
                            { q, rol, estado, actividad },
                            { preserveState: true },
                        );
                    }}
                >
                    <Field label="Nombre o correo">
                        <input
                            className={inputClass}
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                        />
                    </Field>
                    <Field label="Rol">
                        <select
                            className={inputClass}
                            value={rol}
                            onChange={(e) => setRol(e.target.value)}
                        >
                            <option value="">Todos</option>
                            <option value="agricultor">Agricultor</option>
                            <option value="asesor">Asesor</option>
                            <option value="administrador">Administrador</option>
                        </select>
                    </Field>
                    <Field label="Estado">
                        <select
                            className={inputClass}
                            value={estado}
                            onChange={(e) => setEstado(e.target.value)}
                        >
                            <option value="">Todos</option>
                            <option value="activo">Activo</option>
                            <option value="pendiente_activacion">
                                Pendiente de activación
                            </option>
                            <option value="suspendido">Suspendido</option>
                        </select>
                    </Field>
                    <Field label="Actividad en casos">
                        <select
                            className={inputClass}
                            value={actividad}
                            onChange={(e) => setActividad(e.target.value)}
                        >
                            <option value="">Todas</option>
                            <option value="reciente">Con actividad en 30 días</option>
                            <option value="inactiva_30">Sin actividad en 30 días</option>
                            <option value="sin_casos">Sin solicitudes ni casos</option>
                        </select>
                    </Field>
                    <button className={buttonClass}>Buscar</button>
                </form>
                <div className="space-y-3">
                    {usuarios.data.map((usuario) => (
                        <Cuenta key={usuario.id} usuario={usuario} />
                    ))}
                    {usuarios.data.length === 0 && (
                        <p>No hay cuentas con estos filtros.</p>
                    )}
                </div>
                <Pagination pagina={usuarios} />
            </Section>
        </Workspace>
    );
}

function ultimaActividad(usuario: UsuarioEquipo): string {
    const fechas = [usuario.ultima_solicitud_en, usuario.ultimo_caso_en]
        .filter((fecha): fecha is string => Boolean(fecha))
        .sort()
        .reverse();

    return fechas[0] ? fecha(fechas[0]) : 'Sin actividad registrada';
}

function SummaryCard({
    label,
    value,
    tone,
}: {
    label: string;
    value: number;
    tone: 'emerald' | 'amber' | 'slate' | 'violet';
}) {
    const tonos = {
        emerald: 'border-emerald-100 bg-emerald-50 text-emerald-950',
        amber: 'border-amber-100 bg-amber-50 text-amber-950',
        slate: 'border-slate-200 bg-slate-50 text-slate-900',
        violet: 'border-violet-100 bg-violet-50 text-violet-950',
    };

    return (
        <div className={`rounded-xl border p-4 ${tonos[tone]}`}>
            <p className="text-3xl font-black">{value}</p>
            <p className="mt-1 text-sm font-semibold">{label}</p>
        </div>
    );
}
