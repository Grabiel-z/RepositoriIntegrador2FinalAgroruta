import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import {
    Workspace,
    Section,
    Field,
    Estado,
    Prioridad,
    Pagination,
    caseUrl,
    casesUrl,
    fecha,
    inputClass,
    buttonClass,
} from '@/components/gestion';
import { create } from '@/routes/ayuda/solicitudes';
import type { CasoResumen, Pagina, Rol } from '@/types/soporte';
export default function Solicitudes({
    casos,
    filtros,
    asesores,
}: {
    casos: Pagina<CasoResumen>;
    filtros: {
        q?: string;
        estado?: string;
        prioridad?: string;
        tema?: string;
        asesor_id?: number;
        asignacion?: string;
        desde?: string;
        hasta?: string;
        sin_leer?: boolean;
    };
    asesores: { id: number; name: string }[];
}) {
    const rol = usePage().props.auth.user.rol as Rol;
    const [q, setQ] = useState(filtros.q ?? '');
    const [estado, setEstado] = useState(filtros.estado ?? '');
    const [prioridad, setPrioridad] = useState(filtros.prioridad ?? '');
    const [tema, setTema] = useState(filtros.tema ?? '');
    const [asesor, setAsesor] = useState(String(filtros.asesor_id ?? ''));
    const [asignacion, setAsignacion] = useState(filtros.asignacion ?? 'todas');
    const [desde, setDesde] = useState(filtros.desde ?? '');
    const [hasta, setHasta] = useState(filtros.hasta ?? '');
    const [sinLeer, setSinLeer] = useState(Boolean(filtros.sin_leer));
    return (
        <Workspace
            title={
                rol === 'agricultor'
                    ? 'Soporte'
                    : rol === 'asesor'
                      ? 'Mis casos'
                      : 'Atención al agricultor'
            }
            description="Consulta el estado y las respuestas de cada solicitud."
            actions={
                rol === 'agricultor' && (
                    <Link className={buttonClass} href={create()}>
                        Nueva consulta
                    </Link>
                )
            }
        >
            <details className="rounded-xl border border-slate-200 bg-white p-4">
                <summary className="min-h-11 cursor-pointer py-2 text-sm font-semibold text-slate-600">
                    Buscar y filtrar conversaciones
                </summary>
                <Section>
                    <form
                        className="flex flex-wrap items-end gap-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get(
                                casesUrl(rol),
                                {
                                    q,
                                    estado,
                                    prioridad,
                                    tema,
                                    asesor_id: asesor || undefined,
                                    asignacion,
                                    desde,
                                    hasta,
                                    sin_leer: sinLeer ? 1 : 0,
                                },
                                { preserveState: true },
                            );
                        }}
                    >
                        <Field label="Buscar">
                            <input
                                className={inputClass}
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder="Código, asunto o nombre"
                            />
                        </Field>
                        <Field label="Estado">
                            <select
                                className={inputClass}
                                value={estado}
                                onChange={(e) => setEstado(e.target.value)}
                            >
                                <option value="">Todos</option>
                                <option value="abierto">Abierto</option>
                                <option value="en_atencion">En atención</option>
                                <option value="esperando_agricultor">
                                    Esperando al agricultor
                                </option>
                                <option value="resuelto">
                                    Solución propuesta
                                </option>
                                <option value="cerrado">Cerrado</option>
                            </select>
                        </Field>
                        <Field label="Prioridad">
                            <select
                                className={inputClass}
                                value={prioridad}
                                onChange={(e) => setPrioridad(e.target.value)}
                            >
                                <option value="">Todas</option>
                                <option value="critica">Crítica</option>
                                <option value="alta">Alta</option>
                                <option value="media">Media</option>
                                <option value="baja">Baja</option>
                            </select>
                        </Field>
                        <Field label="Tema">
                            <select
                                className={inputClass}
                                value={tema}
                                onChange={(e) => setTema(e.target.value)}
                            >
                                <option value="">Todos</option>
                                <option value="app">Uso de la app</option>
                                <option value="requisito">Requisito</option>
                                <option value="documentos">Documentos</option>
                                <option value="certificacion">
                                    Certificación
                                </option>
                                <option value="otro">Otro</option>
                            </select>
                        </Field>
                        {rol === 'administrador' && (
                            <>
                                <Field label="Asignación">
                                    <select
                                        className={inputClass}
                                        value={asignacion}
                                        onChange={(e) =>
                                            setAsignacion(e.target.value)
                                        }
                                    >
                                        <option value="sin_asignar">
                                            Sin asignar
                                        </option>
                                        <option value="asignados">
                                            Asignados
                                        </option>
                                        <option value="todas">Todas</option>
                                    </select>
                                </Field>
                                <Field label="Asesor">
                                    <select
                                        className={inputClass}
                                        value={asesor}
                                        onChange={(e) =>
                                            setAsesor(e.target.value)
                                        }
                                    >
                                        <option value="">Todos</option>
                                        {asesores.map((a) => (
                                            <option key={a.id} value={a.id}>
                                                {a.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field label="Desde">
                                    <input
                                        type="date"
                                        className={inputClass}
                                        value={desde}
                                        onChange={(e) =>
                                            setDesde(e.target.value)
                                        }
                                    />
                                </Field>
                                <Field label="Hasta">
                                    <input
                                        type="date"
                                        className={inputClass}
                                        value={hasta}
                                        onChange={(e) =>
                                            setHasta(e.target.value)
                                        }
                                    />
                                </Field>
                            </>
                        )}
                        <label className="flex min-h-11 items-center gap-2">
                            <input
                                type="checkbox"
                                checked={sinLeer}
                                onChange={(e) => setSinLeer(e.target.checked)}
                            />
                            Solo mensajes nuevos
                        </label>
                        <button className={buttonClass}>Buscar</button>
                    </form>
                </Section>
            </details>
            <Section>
                {casos.data.length === 0 ? (
                    <div className="space-y-3 py-5">
                        <p>No hay conversaciones con esta selección.</p>
                        {rol === 'agricultor' && (
                            <Link className={buttonClass} href={create()}>
                                Escribir mi primera consulta
                            </Link>
                        )}
                    </div>
                ) : (
                    <div className="divide-y divide-slate-200">
                        {casos.data.map((caso) => (
                            <Link
                                key={caso.id}
                                href={caseUrl(caso.id, rol)}
                                className="flex flex-wrap items-center justify-between gap-4 py-4"
                            >
                                <div>
                                    <p className="font-bold">
                                        {caso.asunto}{' '}
                                        {caso.sin_leer && (
                                            <span className="ml-2 text-sm text-amber-800">
                                                Mensaje nuevo
                                            </span>
                                        )}
                                    </p>
                                    <p className="text-sm text-slate-600">
                                        {caso.codigo} · {caso.agricultor} ·{' '}
                                        {caso.asesor ?? 'Sin asignar'}
                                    </p>
                                    <p className="text-sm text-slate-500">
                                        {fecha(caso.fecha)}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <Prioridad prioridad={caso.prioridad} />
                                    <Estado estado={caso.estado} />
                                </div>
                            </Link>
                        ))}
                    </div>
                )}
                <Pagination pagina={casos} />
                {rol === 'agricultor' && (
                    <Link
                        href="/ayuda"
                        className="inline-flex min-h-11 items-center text-sm font-semibold text-emerald-800 underline"
                    >
                        Guía de uso de AgroRuta
                    </Link>
                )}
            </Section>
        </Workspace>
    );
}
