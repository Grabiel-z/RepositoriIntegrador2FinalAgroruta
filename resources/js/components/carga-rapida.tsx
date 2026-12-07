import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { csrf, guardarCola, leerCola } from '@/lib/cola-evidencias';

type Paso = {
    id: number;
    nombre: string;
    documentos_esperados: { codigo: string; nombre: string }[];
};
type Item = {
    id: string;
    archivo: File;
    nombre: string;
    paso: number;
    tipo: string;
    fecha: string;
    vence: string;
    estado: 'pendiente' | 'subiendo' | 'guardado' | 'fallido' | 'cancelado';
    error: string;
    progreso: number;
    sinVencimiento?: boolean;
};
type Cola = { operacion: string; lote: string | null; items: Item[] };
const campo =
    'min-h-11 w-full rounded-lg border border-slate-300 bg-white p-2 text-sm';
const boton =
    'min-h-11 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50';

export default function CargaRapida({
    certificacion,
    pasos,
}: {
    certificacion: number;
    pasos: Paso[];
}) {
    const pagina = usePage().props;
    const usuario = pagina.auth.user.id;
    const clave = `${usuario}:${certificacion}`;
    const [cola, setCola] = useState<Cola>(() => ({
        operacion: crypto.randomUUID(),
        lote: null,
        items: [],
    }));
    const referencia = useRef(cola);
    const trabajando = useRef(false);
    const solicitudes = useRef<Set<XMLHttpRequest>>(new Set());
    const [activo, setActivo] = useState(false);
    const [persistir, setPersistir] = useState(false);
    const [listo, setListo] = useState(false);
    const [confirmado, setConfirmado] = useState(false);
    const [aviso, setAviso] = useState('');
    const [fechasComunes, setFechasComunes] = useState({
        fecha: '',
        vence: '',
        sinVencimiento: false,
    });
    const continuar = useRef(false);
    const cambiar = (actualizar: (prev: Cola) => Cola) => {
        const nueva = actualizar(referencia.current);
        referencia.current = nueva;
        setCola(nueva);
    };
    const actualizar = (id: string, datos: Partial<Item>) =>
        cambiar((prev) => ({
            ...prev,
            items: prev.items.map((i) =>
                i.id === id ? { ...i, ...datos } : i,
            ),
        }));
    useEffect(() => {
        let montado = true;
        void leerCola<Cola>(clave)
            .then((guardada) => {
                if (montado && guardada) {
                    const recuperada = {
                        ...guardada,
                        items: guardada.items.map((i) => ({
                            ...i,
                            archivo: new File([i.archivo], i.nombre, {
                                type: i.archivo.type,
                            }),
                            estado:
                                i.estado === 'subiendo'
                                    ? ('pendiente' as const)
                                    : i.estado,
                            progreso: i.estado === 'guardado' ? 100 : 0,
                        })),
                    };
                    referencia.current = recuperada;
                    setCola(recuperada);
                    setPersistir(true);
                    setAviso(
                        recuperada.items.every((i) =>
                            ['guardado', 'cancelado'].includes(i.estado),
                        )
                            ? 'Lote terminado. Los archivos guardados ya están en sus pasos.'
                            : 'Cola recuperada. Revisa las asignaciones y confirma para continuar.',
                    );
                }
            })
            .catch(() => {
                if (montado)
                    setAviso(
                        'Este navegador no permite conservar archivos pendientes. Mantén la página abierta durante la carga.',
                    );
            })
            .finally(() => {
                if (montado) setListo(true);
            });
        const detener = () => {
            continuar.current = false;
            solicitudes.current.forEach((xhr) => xhr.abort());
        };
        window.addEventListener('agroruta-logout', detener);
        return () => {
            montado = false;
            detener();
            window.removeEventListener('agroruta-logout', detener);
        };
    }, [clave]);
    const firmaCola =
        JSON.stringify(
            cola.items.map(
                ({ progreso: _progreso, archivo: _archivo, ...datos }) => datos,
            ),
        ) +
        cola.operacion +
        cola.lote;
    useEffect(() => {
        if (!listo) return;
        void guardarCola(
            clave,
            persistir ? referencia.current : undefined,
        ).catch(() =>
            setAviso(
                'No se pudo conservar la cola en el dispositivo. Puede faltar espacio. Mantén esta página abierta.',
            ),
        );
    }, [clave, firmaCola, persistir, listo]);

    const agregar = (archivos: FileList | File[]) => {
        const nuevos = Array.from(archivos);
        if (referencia.current.items.length + nuevos.length > 20) {
            setAviso(
                'Máximo 20 archivos por lote. Termina este lote antes de iniciar otro.',
            );
            return;
        }
        if (nuevos.some((f) => f.size > 15 * 1024 * 1024)) {
            setAviso('Cada archivo debe pesar como máximo 15 MB.');
            return;
        }
        cambiar((prev) => ({
            ...prev,
            items: [
                ...prev.items,
                ...nuevos.map((archivo): Item => {
                    const sugerencia = pasos
                        .flatMap((p) =>
                            p.documentos_esperados.map((d) => ({
                                paso: p.id,
                                codigo: d.codigo,
                            })),
                        )
                        .find((d) =>
                            archivo.name
                                .toLowerCase()
                                .replaceAll('-', '_')
                                .includes(d.codigo.toLowerCase()),
                        );
                    return {
                        id: crypto.randomUUID(),
                        archivo,
                        nombre: archivo.name,
                        paso: sugerencia?.paso ?? 0,
                        tipo: sugerencia?.codigo ?? '',
                        fecha: '',
                        vence: '',
                        estado: 'pendiente',
                        error: '',
                        progreso: 0,
                    };
                }),
            ],
        }));
        setConfirmado(false);
    };

    const enviar = (lote: string, item: Item) =>
        new Promise<void>((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            solicitudes.current.add(xhr);
            xhr.open('POST', `/cargas/${lote}/archivos`);
            xhr.timeout = 120000;
            xhr.ontimeout = () =>
                reject(
                    new Error(
                        'La conexión tardó demasiado. Puedes reintentar sin duplicar archivos.',
                    ),
                );
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-XSRF-TOKEN', csrf());
            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable)
                    actualizar(item.id, {
                        progreso: Math.round((e.loaded / e.total) * 100),
                    });
            };
            xhr.onloadend = () => solicitudes.current.delete(xhr);
            xhr.onload = () => {
                if (xhr.status >= 200 && xhr.status < 300) resolve();
                else {
                    let mensaje =
                        'La subida falló. Revisa el archivo y reintenta.';
                    try {
                        const datos = JSON.parse(xhr.responseText) as {
                            errors?: Record<string, string[]>;
                            message?: string;
                        };
                        mensaje = datos.errors
                            ? Object.values(datos.errors).flat().join(' ')
                            : (datos.message ?? mensaje);
                    } catch {
                        /* Respuesta HTTP sin JSON. */
                    }
                    if ([401, 419].includes(xhr.status)) {
                        continuar.current = false;
                        mensaje =
                            'La sesión caducó. Vuelve a iniciar sesión y recupera tu cola.';
                    }
                    reject(new Error(mensaje));
                }
            };
            xhr.onerror = () =>
                reject(
                    new Error(
                        'Conexión interrumpida. El archivo queda pendiente para reintentar.',
                    ),
                );
            xhr.onabort = () =>
                reject(new Error('Carga pausada. Puedes reintentar.'));
            const datos = new FormData();
            datos.append('operacion', item.id);
            datos.append('paso_id', String(item.paso));
            datos.append('archivo', item.archivo, item.nombre);
            datos.append('titulo', item.nombre.slice(0, 100));
            if (item.tipo) datos.append('tipo_documento_codigo', item.tipo);
            if (item.fecha) datos.append('fecha_documento', item.fecha);
            if (item.vence && !item.sinVencimiento)
                datos.append('fecha_vencimiento', item.vence);
            if (item.sinVencimiento) datos.append('sin_vencimiento', '1');
            xhr.send(datos);
        });

    const iniciar = async () => {
        if (trabajando.current || !confirmado) return;
        const pendientes = referencia.current.items.filter((i) =>
            ['pendiente', 'fallido'].includes(i.estado),
        );
        if (pendientes.some((i) => !i.paso || !i.tipo)) {
            setAviso(
                'Asigna un paso y un tipo documental a cada archivo antes de iniciar.',
            );
            return;
        }
        continuar.current = true;
        if (!navigator.onLine) {
            setAviso(
                'Sin conexión. La carga continuará cuando vuelva la red y la página esté abierta.',
            );
            return;
        }
        trabajando.current = true;
        setActivo(true);
        setAviso('');
        try {
            let lote = referencia.current.lote;
            if (!lote) {
                const respuesta = await fetch(
                    `/certificaciones/${certificacion}/cargas`,
                    {
                        method: 'POST',
                        signal: AbortSignal.timeout(60000),
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-XSRF-TOKEN': csrf(),
                        },
                        body: JSON.stringify({
                            operacion: referencia.current.operacion,
                        }),
                    },
                );
                if (!respuesta.ok)
                    throw new Error(
                        'No se pudo iniciar el lote. Revisa tu sesión y reintenta.',
                    );
                const datos = (await respuesta.json()) as { id: string };
                lote = datos.id;
                cambiar((prev) => ({ ...prev, lote }));
            }
            const respuesta = await fetch(`/cargas/${lote}`, {
                signal: AbortSignal.timeout(60000),
                headers: { Accept: 'application/json' },
            });
            if (!respuesta.ok)
                throw new Error(
                    'No se pudo recuperar el estado del lote. Revisa tu sesión.',
                );
            const remoto = (await respuesta.json()) as {
                items: {
                    operacion: string;
                    estado: string;
                    paso_certificacion_id: number;
                }[];
            };
            for (const item of remoto.items)
                if (item.estado === 'guardado')
                    actualizar(item.operacion, {
                        estado: 'guardado',
                        paso: item.paso_certificacion_id,
                        progreso: 100,
                        error: '',
                    });
            const colaTrabajo = referencia.current.items.filter((i) =>
                ['pendiente', 'fallido'].includes(i.estado),
            );
            let indice = 0;
            let fallos = 0;
            const trabajador = async () => {
                while (
                    continuar.current &&
                    navigator.onLine &&
                    indice < colaTrabajo.length
                ) {
                    if (fallos > 0 && solicitudes.current.size > 0) return;
                    const item = colaTrabajo[indice++];
                    actualizar(item.id, {
                        estado: 'subiendo',
                        error: '',
                        progreso: 0,
                    });
                    try {
                        await enviar(lote, item);
                        actualizar(item.id, {
                            estado: 'guardado',
                            progreso: 100,
                        });
                    } catch (error) {
                        fallos++;
                        actualizar(item.id, {
                            estado: 'fallido',
                            error:
                                error instanceof Error
                                    ? error.message
                                    : 'Error al subir.',
                        });
                    }
                }
            };
            await Promise.all([trabajador(), trabajador()]);
            if (
                referencia.current.items.every((i) =>
                    ['guardado', 'cancelado'].includes(i.estado),
                )
            ) {
                continuar.current = false;
                setAviso(
                    'Lote terminado. Los archivos guardados ya están en sus pasos.',
                );
                router.reload({ only: ['certificacion'] });
            } else
                setAviso(
                    'Hay archivos pendientes o fallidos. Los guardados se conservaron. Puedes reintentar.',
                );
        } catch (error) {
            setAviso(
                error instanceof TypeError ||
                    (error instanceof DOMException &&
                        ['TimeoutError', 'AbortError'].includes(error.name))
                    ? 'No se pudo conectar con AgroRuta. Tus pendientes se conservan; reintenta cuando vuelva la conexión.'
                    : error instanceof Error
                      ? error.message
                      : 'No se pudo continuar.',
            );
        } finally {
            trabajando.current = false;
            setActivo(false);
        }
    };
    const iniciarRef = useRef(iniciar);
    iniciarRef.current = iniciar;
    useEffect(() => {
        const online = () => {
            if (continuar.current) void iniciarRef.current();
        };
        const offline = () => {
            solicitudes.current.forEach((xhr) => xhr.abort());
            setAviso('Sin conexión. La carga está pausada.');
        };
        window.addEventListener('online', online);
        window.addEventListener('offline', offline);
        return () => {
            window.removeEventListener('online', online);
            window.removeEventListener('offline', offline);
        };
    }, []);
    const pendientes = cola.items.filter(
        (i) => !['guardado', 'cancelado'].includes(i.estado),
    ).length;
    if (pagina.seguimientoEnabled === false) return null;
    return (
        <section
            className="my-6 space-y-4 rounded-2xl border border-emerald-200 bg-white p-5"
            aria-label="Asistente de carga rápida"
        >
            <h2 className="text-xl font-bold">Asistente de carga rápida</h2>
            <p className="text-sm text-slate-600">
                Selecciona hasta 20 archivos, asigna cada uno a un paso y
                confirma las asociaciones. Máximo 15 MB por archivo.
            </p>
            <p role="status" aria-live="polite" className="text-sm font-medium">
                {aviso}
            </p>
            <div
                className="rounded-xl border-2 border-dashed border-emerald-300 p-5"
                onDragOver={(e) => e.preventDefault()}
                onDrop={(e) => {
                    e.preventDefault();
                    if (!activo) agregar(e.dataTransfer.files);
                }}
            >
                <label className="grid gap-3 font-semibold">
                    Arrastra tus evidencias aquí o selecciona archivos
                    <input
                        className={campo}
                        type="file"
                        multiple
                        disabled={activo || !listo}
                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv,.txt,.json,.geojson,.kml,.kmz"
                        onChange={(e) => {
                            if (e.target.files) agregar(e.target.files);
                            e.target.value = '';
                        }}
                    />
                </label>
            </div>
            <label className="flex min-h-11 items-center gap-3 text-sm">
                <input
                    type="checkbox"
                    checked={persistir}
                    onChange={(e) => setPersistir(e.target.checked)}
                />
                Conservar pendientes en este dispositivo para recuperarlos al
                volver. Caducan en 24 horas desde su última modificación y se
                borran al volver a leerlos o al cerrar sesión. Evita equipos compartidos.
            </label>
            {pendientes > 0 && (
                <fieldset className="grid gap-3 rounded-lg border p-4 sm:grid-cols-2">
                    <legend className="px-2 text-sm font-semibold">
                        Fechas comunes para los pendientes
                    </legend>
                    <label className="grid gap-1 text-sm">
                        Fecha del documento
                        <input
                            className={campo}
                            type="date"
                            value={fechasComunes.fecha}
                            onChange={(e) =>
                                setFechasComunes((p) => ({
                                    ...p,
                                    fecha: e.target.value,
                                }))
                            }
                        />
                    </label>
                    <label className="grid gap-1 text-sm">
                        Vencimiento
                        <input
                            className={campo}
                            type="date"
                            disabled={fechasComunes.sinVencimiento}
                            value={fechasComunes.vence}
                            onChange={(e) =>
                                setFechasComunes((p) => ({
                                    ...p,
                                    vence: e.target.value,
                                }))
                            }
                        />
                    </label>
                    <label className="flex min-h-11 items-center gap-3 text-sm">
                        <input
                            type="checkbox"
                            checked={fechasComunes.sinVencimiento}
                            onChange={(e) =>
                                setFechasComunes((p) => ({
                                    ...p,
                                    sinVencimiento: e.target.checked,
                                    vence: '',
                                }))
                            }
                        />
                        Sin caducidad declarada
                    </label>
                    <button
                        type="button"
                        className={boton}
                        disabled={activo}
                        onClick={() =>
                            cambiar((p) => ({
                                ...p,
                                items: p.items.map((i) =>
                                    ['guardado', 'cancelado'].includes(i.estado)
                                        ? i
                                        : { ...i, ...fechasComunes },
                                ),
                            }))
                        }
                    >
                        Aplicar fechas a todos los pendientes
                    </button>
                </fieldset>
            )}
            {cola.items.length > 0 && (
                <div className="space-y-4">
                    {cola.items.map((item) =>
                        item.estado === 'guardado' ? (
                            <article
                                key={item.id}
                                className="flex flex-wrap justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm"
                            >
                                <strong>{item.nombre}</strong>
                                <span>
                                    Guardado ·{' '}
                                    {
                                        pasos.find((p) => p.id === item.paso)
                                            ?.nombre
                                    }
                                </span>
                            </article>
                        ) : (
                            <article
                                key={item.id}
                                className="grid gap-3 rounded-xl border border-slate-200 p-4 sm:grid-cols-2"
                            >
                                <p className="font-semibold break-all sm:col-span-2">
                                    {item.nombre} · {item.estado}{' '}
                                    {item.estado === 'subiendo' &&
                                        `${item.progreso} %`}
                                </p>
                                <label className="grid gap-1 text-sm">
                                    Paso de destino
                                    <select
                                        className={campo}
                                        disabled={
                                            activo ||
                                            ['guardado', 'cancelado'].includes(
                                                item.estado,
                                            )
                                        }
                                        value={item.paso}
                                        onChange={(e) => {
                                            actualizar(item.id, {
                                                paso: Number(e.target.value),
                                                tipo: '',
                                            });
                                            setConfirmado(false);
                                        }}
                                    >
                                        <option value={0}>
                                            Selecciona un paso
                                        </option>
                                        {pasos.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.nombre}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                                <label className="grid gap-1 text-sm">
                                    Tipo de documento
                                    <select
                                        className={campo}
                                        disabled={
                                            activo ||
                                            ['guardado', 'cancelado'].includes(
                                                item.estado,
                                            )
                                        }
                                        value={item.tipo}
                                        onChange={(e) => {
                                            actualizar(item.id, {
                                                tipo: e.target.value,
                                            });
                                            setConfirmado(false);
                                        }}
                                    >
                                        <option value="">
                                            Selecciona el tipo
                                        </option>
                                        {pasos
                                            .find((p) => p.id === item.paso)
                                            ?.documentos_esperados.map((d) => (
                                                <option
                                                    key={d.codigo}
                                                    value={d.codigo}
                                                >
                                                    {d.nombre}
                                                </option>
                                            ))}
                                        <option value="otra_evidencia">
                                            Otra evidencia
                                        </option>
                                    </select>
                                </label>
                                <label className="grid gap-1 text-sm">
                                    Fecha del documento
                                    <input
                                        className={campo}
                                        type="date"
                                        disabled={activo}
                                        value={item.fecha}
                                        onChange={(e) =>
                                            actualizar(item.id, {
                                                fecha: e.target.value,
                                            })
                                        }
                                    />
                                </label>
                                <label className="grid gap-1 text-sm">
                                    Vencimiento si se conoce
                                    <input
                                        className={campo}
                                        type="date"
                                        min={item.fecha}
                                        disabled={activo || item.sinVencimiento}
                                        value={item.vence}
                                        onChange={(e) =>
                                            actualizar(item.id, {
                                                vence: e.target.value,
                                            })
                                        }
                                    />
                                </label>
                                <label className="flex min-h-11 items-center gap-3 text-sm">
                                    <input
                                        type="checkbox"
                                        disabled={activo}
                                        checked={item.sinVencimiento ?? false}
                                        onChange={(e) =>
                                            actualizar(item.id, {
                                                sinVencimiento:
                                                    e.target.checked,
                                                vence: '',
                                            })
                                        }
                                    />
                                    Sin caducidad declarada
                                </label>
                                {item.error && (
                                    <p className="text-sm text-red-800 sm:col-span-2">
                                        {item.error}
                                    </p>
                                )}
                                {item.estado === 'pendiente' && !activo && (
                                    <button
                                        className="text-left text-sm text-red-800 underline"
                                        onClick={() =>
                                            actualizar(item.id, {
                                                estado: 'cancelado',
                                            })
                                        }
                                    >
                                        Excluir de esta carga
                                    </button>
                                )}
                            </article>
                        ),
                    )}
                </div>
            )}
            {cola.items.length > 0 && (
                <>
                    <label className="flex min-h-11 items-center gap-3 text-sm">
                        <input
                            type="checkbox"
                            checked={confirmado}
                            disabled={activo}
                            onChange={(e) => setConfirmado(e.target.checked)}
                        />
                        Revisé y confirmo los destinos y tipos de los archivos
                    </label>
                    <div className="flex flex-wrap gap-3">
                        <button
                            className={boton}
                            disabled={activo || !confirmado || pendientes === 0}
                            onClick={() => void iniciar()}
                        >
                            Guardar o reintentar pendientes ({pendientes})
                        </button>
                        {activo && (
                            <button
                                className="min-h-11 rounded-lg border px-4"
                                onClick={() => {
                                    continuar.current = false;
                                    solicitudes.current.forEach((xhr) =>
                                        xhr.abort(),
                                    );
                                }}
                            >
                                Pausar
                            </button>
                        )}
                        {pendientes === 0 && !activo && (
                            <button
                                className="min-h-11 rounded-lg border px-4"
                                onClick={() => {
                                    cambiar(() => ({
                                        operacion: crypto.randomUUID(),
                                        lote: null,
                                        items: [],
                                    }));
                                    setConfirmado(false);
                                }}
                            >
                                Iniciar otro lote
                            </button>
                        )}
                    </div>
                </>
            )}
        </section>
    );
}
