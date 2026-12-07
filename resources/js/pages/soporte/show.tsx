import AdjuntarSoporte from '@/components/adjuntar-soporte';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import {
    useConfirmation,
    Workspace,
    Section,
    Field,
    Estado,
    Prioridad,
    casesUrl,
    fecha,
    inputClass,
    buttonClass,
    secondaryClass,
} from '@/components/gestion';
import { mensaje, estado, compartir, revocar } from '@/routes/atencion';
import { asignar } from '@/routes/administracion/casos';
import { download } from '@/routes/soporte/documentos';
import type { ArchivoDisponible, Caso, Rol } from '@/types/soporte';

const guiaEstado: Record<Caso['estado'], { titulo: string; mensaje: string }> =
    {
        abierto: {
            titulo: 'Solicitud registrada',
            mensaje:
                'El equipo revisará tu caso y asignará a la persona que pueda orientarte.',
        },
        en_atencion: {
            titulo: 'Tu caso está siendo atendido',
            mensaje:
                'Revisa la conversación y responde si el asesor te solicita algún dato adicional.',
        },
        esperando_agricultor: {
            titulo: 'El equipo necesita tu respuesta',
            mensaje:
                'Responde en esta conversación para que el asesor pueda continuar con la orientación.',
        },
        resuelto: {
            titulo: 'Hay una orientación propuesta',
            mensaje:
                'Revisa la respuesta. Puedes confirmar que te ayudó o indicar que necesitas continuar.',
        },
        cerrado: {
            titulo: 'Este caso quedó cerrado',
            mensaje:
                'La conversación se conserva como referencia. Si aparece una duda nueva, puedes crear otra solicitud.',
        },
    };

export default function Solicitud({
    caso,
    archivos,
    asesores,
}: {
    caso: Caso;
    archivos: ArchivoDisponible[];
    asesores: { id: number; name: string; abiertos: number }[];
}) {
    const { confirmar, dialogo } = useConfirmation();
    const rol = usePage().props.auth.user.rol as Rol;
    const respuesta = useForm({
        cuerpo: '',
        identificador_envio: crypto.randomUUID(),
        revision: caso.revision,
    });
    const cambio = useForm({
        accion: 'en_atencion',
        motivo: '',
        revision: caso.revision,
    });
    const asignacion = useForm({
        asesor_id: caso.asesor_id ? String(caso.asesor_id) : '',
        motivo: 'Asignación de atención',
        revision: caso.revision,
    });
    const permiso = useForm({
        documento: '',
        consentimiento: false,
        revision: caso.revision,
    });
    function cambiar(accion: string) {
        cambio.transform((datos) => ({
            ...datos,
            accion,
            revision: caso.revision,
        }));
        cambio.patch(estado.url(caso.id), { preserveScroll: true });
    }
    const abierto = ['abierto', 'en_atencion', 'esperando_agricultor'].includes(
        caso.estado,
    );
    const estadoActual = guiaEstado[caso.estado];
    return (
        <Workspace
            title={caso.asunto}
            description={`${caso.codigo} · ${caso.agricultor}`}
            actions={
                <Link href={casesUrl(rol)} className={secondaryClass}>
                    Volver a solicitudes
                </Link>
            }
        >
            <div className="flex flex-wrap items-center gap-4">
                <Estado estado={caso.estado} />
                <Prioridad prioridad={caso.prioridad} />
                <p>
                    Asesor:{' '}
                    <strong>{caso.asesor ?? 'Pendiente de asignación'}</strong>
                </p>
            </div>
            <section
                className="rounded-xl border border-emerald-200 bg-emerald-50 p-4"
                role="status"
            >
                <p className="text-sm font-bold text-emerald-950">
                    {estadoActual.titulo}
                </p>
                <p className="mt-1 text-sm leading-relaxed text-emerald-900">
                    {estadoActual.mensaje}
                </p>
            </section>
            <details className="rounded-xl border border-slate-200 bg-white p-4">
                <summary className="min-h-11 cursor-pointer py-2 text-sm font-semibold text-slate-600">
                    Plazos de atención
                </summary>
                <Section title="Objetivos de atención del piloto">
                    {caso.sla.politica ? (
                        <div className="grid gap-4 sm:grid-cols-2">
                            {(['respuesta', 'resolucion'] as const).map(
                                (fase) => {
                                    const medicion = caso.sla[fase];
                                    const etiquetas = {
                                        en_plazo: 'Atendido en plazo',
                                        vencido: 'Objetivo vencido',
                                        pendiente: 'Dentro del plazo',
                                        cancelado: 'Solicitud cancelada',
                                        sin_medicion: 'Sin medición',
                                    };
                                    return (
                                        <div
                                            key={fase}
                                            className="rounded-lg border border-slate-200 p-3"
                                        >
                                            <h3 className="font-semibold">
                                                {fase === 'respuesta'
                                                    ? 'Primera respuesta'
                                                    : 'Primera solución propuesta'}
                                            </h3>
                                            <p
                                                className={
                                                    medicion.estado ===
                                                    'vencido'
                                                        ? 'font-semibold text-red-700'
                                                        : 'text-slate-700'
                                                }
                                            >
                                                {etiquetas[medicion.estado]}
                                            </p>
                                            <p className="text-sm">
                                                Objetivo:{' '}
                                                {medicion.objetivo_minutos}{' '}
                                                minutos corridos.
                                            </p>
                                            {medicion.limite && (
                                                <p className="text-sm">
                                                    Hasta{' '}
                                                    {fecha(medicion.limite)}
                                                </p>
                                            )}
                                        </div>
                                    );
                                },
                            )}
                        </div>
                    ) : (
                        <p>
                            Solicitud anterior a la política de atención: sin
                            medición retroactiva.
                        </p>
                    )}
                    <p className="mt-3 text-xs text-slate-600">
                        Objetivos del piloto, sujetos a aceptación operativa. La
                        espera de información no pausa el tiempo. Una reapertura
                        conserva la medición de la primera atención.
                    </p>
                </Section>
            </details>
            {!caso.solicitante_activo && (
                <p role="status" className="rounded-lg bg-amber-50 p-4">
                    La cuenta del agricultor no está activa. La atención y el
                    acceso documental están bloqueados.
                </p>
            )}
            <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
                <div className="space-y-6">
                    <Section title="Conversación">
                        <div className="space-y-4">
                            {caso.mensajes.map((msg) => (
                                <article
                                    key={msg.id}
                                    className="rounded-lg border border-slate-200 bg-slate-50 p-4"
                                >
                                    <div className="flex flex-wrap justify-between gap-2">
                                        <strong>{msg.autor}</strong>
                                        <time className="text-sm text-slate-500">
                                            {fecha(msg.fecha)}
                                        </time>
                                    </div>
                                    <p className="mt-2 break-words whitespace-pre-wrap">
                                        {msg.cuerpo}
                                    </p>
                                </article>
                            ))}
                        </div>
                        {caso.puede_responder && (
                            <form
                                className="space-y-3 border-t border-slate-200 pt-4"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    respuesta.transform((datos) => ({
                                        ...datos,
                                        revision: caso.revision,
                                    }));
                                    respuesta.post(mensaje.url(caso.id), {
                                        preserveScroll: true,
                                        onSuccess: () => {
                                            respuesta.setData('cuerpo', '');
                                            respuesta.setData(
                                                'identificador_envio',
                                                crypto.randomUUID(),
                                            );
                                        },
                                    });
                                }}
                            >
                                <Field label="Tu respuesta">
                                    <textarea
                                        rows={4}
                                        className={inputClass}
                                        maxLength={3000}
                                        required
                                        value={respuesta.data.cuerpo}
                                        onChange={(e) =>
                                            respuesta.setData(
                                                'cuerpo',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <button
                                    className={buttonClass}
                                    disabled={respuesta.processing}
                                >
                                    {respuesta.processing
                                        ? 'Enviando…'
                                        : 'Enviar respuesta'}
                                </button>
                            </form>
                        )}
                    </Section>
                    {rol === 'asesor' && caso.puede_responder && (
                        <Section title="Seguimiento de atención">
                            <Field label="Explicación o solución">
                                <textarea
                                    rows={3}
                                    className={inputClass}
                                    maxLength={3000}
                                    value={cambio.data.motivo}
                                    onChange={(e) =>
                                        cambio.setData('motivo', e.target.value)
                                    }
                                />
                            </Field>
                            <div className="flex flex-wrap gap-3">
                                <button
                                    className={secondaryClass}
                                    disabled={cambio.processing}
                                    onClick={() => cambiar('en_atencion')}
                                >
                                    Mantener en atención
                                </button>
                                <button
                                    className={secondaryClass}
                                    disabled={cambio.processing}
                                    onClick={() =>
                                        cambiar('esperando_agricultor')
                                    }
                                >
                                    Esperar al agricultor
                                </button>
                                <button
                                    className={buttonClass}
                                    disabled={cambio.processing}
                                    onClick={() => cambiar('resuelto')}
                                >
                                    Proponer solución
                                </button>
                            </div>
                            <p className="text-sm text-slate-600">
                                La orientación no aprueba certificados ni
                                modifica el expediente.
                            </p>
                        </Section>
                    )}
                    {rol === 'agricultor' && caso.estado !== 'cerrado' && (
                        <details
                            className="rounded-xl border border-slate-200 bg-white p-4"
                            open={caso.estado === 'resuelto'}
                        >
                            <summary className="min-h-11 cursor-pointer py-2 text-sm font-semibold text-slate-600">
                                Opciones de la consulta
                            </summary>
                            <Section title="Seguimiento de mi solicitud">
                                {caso.estado === 'resuelto' && (
                                    <div className="flex flex-wrap gap-3">
                                        <button
                                            className={buttonClass}
                                            disabled={cambio.processing}
                                            onClick={() => cambiar('confirmar')}
                                        >
                                            Confirmar solución
                                        </button>
                                        <button
                                            className={secondaryClass}
                                            disabled={cambio.processing}
                                            onClick={() => cambiar('reabrir')}
                                        >
                                            Necesito continuar
                                        </button>
                                    </div>
                                )}
                                <Field label="Motivo si deseas cancelar">
                                    <input
                                        className={inputClass}
                                        maxLength={255}
                                        value={cambio.data.motivo}
                                        onChange={(e) =>
                                            cambio.setData(
                                                'motivo',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <button
                                    className={secondaryClass}
                                    disabled={cambio.processing}
                                    onClick={() =>
                                        confirmar(
                                            '¿Cancelar esta solicitud?',
                                            () => {
                                                cambiar('cancelar');
                                            },
                                        )
                                    }
                                >
                                    Cancelar solicitud
                                </button>
                            </Section>
                        </details>
                    )}
                    <details className="rounded-xl border border-slate-200 bg-white p-4">
                        <summary className="min-h-11 cursor-pointer py-2 font-semibold text-slate-600">
                            Ver historial de atención
                        </summary>
                        <Section title="Historial">
                            {caso.eventos.map((evt) => (
                                <div
                                    className="border-b border-slate-100 py-2"
                                    key={evt.id}
                                >
                                    <p className="font-semibold">{evt.tipo}</p>
                                    <p className="text-sm text-slate-600">
                                        {evt.autor} · {fecha(evt.fecha)}
                                    </p>
                                    {typeof evt.datos?.motivo === 'string' && (
                                        <p className="text-sm">
                                            {evt.datos.motivo}
                                        </p>
                                    )}
                                </div>
                            ))}
                        </Section>
                    </details>
                </div>
                <aside className="space-y-6">
                    {rol === 'administrador' &&
                        abierto &&
                        caso.solicitante_activo && (
                            <Section title="Asignar atención">
                                <form
                                    className="space-y-3"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        asignacion.transform((datos) => ({
                                            ...datos,
                                            asesor_id: datos.asesor_id || null,
                                            revision: caso.revision,
                                        }));
                                        asignacion.patch(asignar.url(caso.id), {
                                            preserveScroll: true,
                                        });
                                    }}
                                >
                                    <Field label="Asesor">
                                        <select
                                            className={inputClass}
                                            value={asignacion.data.asesor_id}
                                            onChange={(e) =>
                                                asignacion.setData(
                                                    'asesor_id',
                                                    e.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Sin asignar
                                            </option>
                                            {asesores.map((asesor) => (
                                                <option
                                                    key={asesor.id}
                                                    value={asesor.id}
                                                >
                                                    {asesor.name} ·{' '}
                                                    {asesor.abiertos} abiertos
                                                </option>
                                            ))}
                                        </select>
                                    </Field>
                                    <Field label="Motivo">
                                        <input
                                            className={inputClass}
                                            required
                                            minLength={5}
                                            maxLength={255}
                                            value={asignacion.data.motivo}
                                            onChange={(e) =>
                                                asignacion.setData(
                                                    'motivo',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <button
                                        className={buttonClass}
                                        disabled={asignacion.processing}
                                    >
                                        Guardar asignación
                                    </button>
                                </form>
                                <p className="text-sm text-slate-600">
                                    Cambiar el asesor retira los permisos
                                    anteriores. El agricultor compartirá los
                                    archivos nuevamente.
                                </p>
                            </Section>
                        )}
                    <Section title="Contexto de esta consulta">
                        {caso.contexto?.nombre ? (
                            <dl className="space-y-2">
                                <div>
                                    <dt className="text-sm text-slate-500">
                                        Requisito o certificación
                                    </dt>
                                    <dd>{caso.contexto.nombre}</dd>
                                </div>
                                {caso.contexto.guia?.resumen && (
                                    <p className="whitespace-pre-wrap">
                                        {caso.contexto.guia.resumen}
                                    </p>
                                )}
                                {caso.contexto.version && (
                                    <p>Versión: {caso.contexto.version}</p>
                                )}
                                {caso.contexto.codigo && (
                                    <p>
                                        Código de referencia:{' '}
                                        {caso.contexto.codigo}
                                    </p>
                                )}
                                {caso.contexto.cultivo && (
                                    <p>
                                        {caso.contexto.cultivo} ·{' '}
                                        {caso.contexto.variedad}
                                    </p>
                                )}
                                {caso.contexto.mercado && (
                                    <p>Mercado: {caso.contexto.mercado}</p>
                                )}
                            </dl>
                        ) : (
                            <p>
                                Consulta general. Tu expediente completo no se
                                comparte automáticamente.
                            </p>
                        )}
                    </Section>
                    <Section title="Documentos compartidos">
                        {caso.puede_compartir && (
                            <AdjuntarSoporte
                                caso={caso.id}
                                revision={caso.revision}
                                disponibles={Math.max(
                                    0,
                                    3 -
                                        caso.documentos.filter(
                                            (d) => !d.revocado,
                                        ).length,
                                )}
                            />
                        )}
                        {caso.documentos.length === 0 && (
                            <p>No se han compartido documentos.</p>
                        )}
                        {caso.documentos.map((doc) => (
                            <div
                                key={doc.id}
                                className="space-y-2 border-b border-slate-100 pb-3"
                            >
                                <p className="font-semibold break-words">
                                    {doc.nombre}
                                </p>
                                <p className="text-sm text-slate-600">
                                    {!doc.disponible
                                        ? 'Archivo eliminado'
                                        : doc.revocado
                                          ? 'Acceso retirado'
                                          : 'Compartido para este caso'}
                                </p>
                                {doc.url_propietario && doc.disponible && (
                                    <a
                                        className={secondaryClass}
                                        href={doc.url_propietario}
                                    >
                                        Descargar mi archivo
                                    </a>
                                )}
                                {doc.puede_descargar && (
                                    <a
                                        className={secondaryClass}
                                        href={download.url({
                                            solicitud: caso.id,
                                            comparticion: doc.id,
                                        })}
                                    >
                                        Descargar
                                    </a>
                                )}
                                {rol === 'agricultor' && !doc.revocado && (
                                    <button
                                        className={secondaryClass}
                                        onClick={() =>
                                            confirmar(
                                                '¿Retirar el acceso a este documento?',
                                                () => {
                                                    router.delete(
                                                        revocar.url({
                                                            solicitud: caso.id,
                                                            comparticion:
                                                                doc.id,
                                                        }),
                                                        {
                                                            data: {
                                                                revision:
                                                                    caso.revision,
                                                            },
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                },
                                            )
                                        }
                                    >
                                        Retirar acceso
                                    </button>
                                )}
                            </div>
                        ))}
                        {caso.puede_compartir && (
                            <form
                                className="space-y-3"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    permiso.transform((datos) => ({
                                        ...datos,
                                        revision: caso.revision,
                                    }));
                                    permiso.post(compartir.url(caso.id), {
                                        preserveScroll: true,
                                        onSuccess: () => permiso.reset(),
                                    });
                                }}
                            >
                                <Field label="Seleccionar documento propio">
                                    <select
                                        className={inputClass}
                                        value={permiso.data.documento}
                                        required
                                        onChange={(e) =>
                                            permiso.setData(
                                                'documento',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="">
                                            Selecciona un archivo
                                        </option>
                                        {archivos.map((archivo) => (
                                            <option
                                                key={archivo.referencia}
                                                value={archivo.referencia}
                                            >
                                                {archivo.nombre}{' '}
                                                {archivo.origen
                                                    ? `· ${archivo.origen}`
                                                    : ''}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        required
                                        checked={permiso.data.consentimiento}
                                        onChange={(e) =>
                                            permiso.setData(
                                                'consentimiento',
                                                e.target.checked,
                                            )
                                        }
                                    />
                                    Autorizo su descarga por el asesor asignado.
                                    Retirar el permiso impide nuevas descargas,
                                    pero no elimina copias ya descargadas.
                                </label>
                                <button
                                    className={buttonClass}
                                    disabled={permiso.processing}
                                >
                                    Compartir documento
                                </button>
                            </form>
                        )}
                    </Section>
                </aside>
            </div>
            {dialogo}
        </Workspace>
    );
}
