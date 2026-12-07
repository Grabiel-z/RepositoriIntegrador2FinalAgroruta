import { Link, useForm } from '@inertiajs/react';
import {
    useConfirmation,
    Workspace,
    Section,
    Field,
    inputClass,
    buttonClass,
    secondaryClass,
    fecha,
} from '@/components/gestion';
import { index } from '@/routes/administracion/catalogo';
import {
    store,
    update,
    clonar,
    publicar,
    deshabilitar,
    preview as previewRoute,
} from '@/routes/administracion/catalogo/versiones';
import type { Catalogo, Fuente, VersionRegla } from '@/types/soporte';
const claves = [
    'cultivos',
    'variedades',
    'presentaciones',
    'destinos',
    'perfiles_comprador',
] as const;
const labels = {
    cultivos: 'Cultivos',
    variedades: 'Variedades',
    presentaciones: 'Presentaciones',
    destinos: 'Países destino (US, GB, EU)',
    perfiles_comprador: 'Perfiles de comprador',
};
function lista(value: string) {
    return value
        .split(',')
        .map((v) => v.trim())
        .filter(Boolean);
}
type Preview = {
    codigo_tramite: string;
    nombre: string;
    origen_regla: { version: string; advertencias?: string[] };
};
function Editor({
    catalogo,
    fuentes,
    dependencias,
    version,
    preview,
    diferencias = [],
    version_anterior,
    previsualizada = false,
}: {
    catalogo: Catalogo;
    fuentes: Fuente[];
    dependencias: { codigo: string; nombre: string }[];
    version: VersionRegla | null;
    preview: Preview[] | null;
    diferencias?: { campo: string; anterior: unknown; nuevo: unknown }[];
    version_anterior?: string | null;
    previsualizada?: boolean;
}) {
    const { confirmar, dialogo } = useConfirmation();
    const editable = !version || version.estado_catalogo === 'borrador';
    const form = useForm({
        version: version?.version ?? '',
        fuente_regulatoria_id: String(version?.fuente_regulatoria_id ?? ''),
        tipo_regla: version?.tipo_regla ?? 'informativo',
        explicacion: version?.explicacion ?? '',
        instruccion_resumen: version?.instruccion_productor?.resumen ?? '',
        etapa_codigo: version?.etapa_codigo ?? 'PREPARAR_PREDIO',
        etapa_nombre: version?.etapa_nombre ?? 'Prepara tu predio',
        etapa_descripcion: version?.etapa_descripcion ?? '',
        orden_etapa: version?.orden_etapa ?? 1,
        orden_paso: version?.orden_paso ?? 1,
        cultivos: (version?.condiciones?.cultivos ?? []).join(', '),
        variedades: (version?.condiciones?.variedades ?? []).join(', '),
        presentaciones: (version?.condiciones?.presentaciones ?? []).join(', '),
        destinos: (version?.condiciones?.destinos ?? []).join(', '),
        perfiles_comprador: (
            version?.condiciones?.perfiles_comprador ?? []
        ).join(', '),
        dependencias: version?.dependencias ?? ([] as string[]),
        evidencias: (version?.evidencias_esperadas ?? []).join('\n'),
        vigente_desde: version?.vigente_desde?.slice(0, 10) ?? '',
        vigente_hasta: version?.vigente_hasta?.slice(0, 10) ?? '',
        costo_tipo: version?.configuracion_costo?.tipo ?? 'no_disponible',
        monto_fijo: String(version?.configuracion_costo?.monto_fijo ?? ''),
        base: String(version?.configuracion_costo?.base ?? ''),
        por_hectarea: String(version?.configuracion_costo?.por_hectarea ?? ''),
        formula: version?.configuracion_costo?.formula ?? '',
        moneda: version?.configuracion_costo?.moneda ?? 'PEN',
    });
    const copia = useForm({
        version: version ? version.version + '.copia' : '',
    });
    const publicacion = useForm({ motivo: '', current_password: '' });
    const simulacion = useForm({
        cultivo: version?.condiciones?.cultivos?.[0] ?? 'Mango',
        variedad: version?.condiciones?.variedades?.[0] ?? 'Edward',
        presentacion: 'fresco',
        pais_destino_codigo: version?.condiciones?.destinos?.[0] ?? 'US',
        perfil_comprador_codigo: 'US_IMPORTER',
        hectareas: 1,
    });
    function guardar() {
        form.transform((d) => ({
            version: d.version,
            fuente_regulatoria_id: Number(d.fuente_regulatoria_id),
            tipo_regla: d.tipo_regla,
            explicacion: d.explicacion,
            instruccion_resumen: d.instruccion_resumen,
            etapa_codigo: d.etapa_codigo,
            etapa_nombre: d.etapa_nombre,
            etapa_descripcion: d.etapa_descripcion,
            orden_etapa: d.orden_etapa,
            orden_paso: d.orden_paso,
            condiciones: Object.fromEntries(
                claves.map((clave) => [clave, lista(d[clave])]),
            ),
            dependencias: d.dependencias,
            evidencias_esperadas: d.evidencias
                .split('\n')
                .map((v) => v.trim())
                .filter(Boolean),
            vigente_desde: d.vigente_desde || null,
            vigente_hasta: d.vigente_hasta || null,
            configuracion_costo: {
                tipo: d.costo_tipo,
                moneda: d.moneda,
                requiere_revision: true,
                monto_fijo: d.monto_fijo === '' ? null : Number(d.monto_fijo),
                base: d.base === '' ? null : Number(d.base),
                por_hectarea:
                    d.por_hectarea === '' ? null : Number(d.por_hectarea),
                formula: d.formula || null,
            },
        }));
        if (version)
            form.patch(
                update.url({ requisito: catalogo.id, version: version.id }),
                { onSuccess: () => form.setDefaults() },
            );
        else form.post(store.url(catalogo.id));
    }
    return (
        <Workspace
            title={`${catalogo.codigo}: ${version ? version.version : 'Nueva versión'}`}
            description={catalogo.nombre}
            actions={
                <Link className={secondaryClass} href={index()}>
                    Volver al catálogo
                </Link>
            }
        >
            <Section
                title={editable ? 'Preparar borrador' : 'Versión de consulta'}
            >
                {version && (
                    <p>
                        Estado:{' '}
                        <strong>
                            {version.estado_catalogo.replaceAll('_', ' ')}
                        </strong>{' '}
                        · Publicada: {fecha(version.publicado_en)}
                    </p>
                )}
                {!editable && (
                    <p>
                        Para modificar instrucciones o reglas, crea una nueva
                        versión.
                    </p>
                )}
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        guardar();
                    }}
                >
                    <fieldset
                        disabled={!editable}
                        className="grid gap-4 sm:grid-cols-2"
                    >
                        <Field label="Identificador de versión">
                            <input
                                className={inputClass}
                                required
                                value={form.data.version}
                                onChange={(e) =>
                                    form.setData('version', e.target.value)
                                }
                            />
                        </Field>
                        <Field label="Fuente">
                            <select
                                className={inputClass}
                                required
                                value={form.data.fuente_regulatoria_id}
                                onChange={(e) =>
                                    form.setData(
                                        'fuente_regulatoria_id',
                                        e.target.value,
                                    )
                                }
                            >
                                <option value="">Selecciona una fuente</option>
                                {fuentes.map((fuente) => (
                                    <option key={fuente.id} value={fuente.id}>
                                        {fuente.titulo} ·{' '}
                                        {fuente.estado_revision}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Tipo de regla">
                            <select
                                className={inputClass}
                                value={form.data.tipo_regla}
                                onChange={(e) =>
                                    form.setData('tipo_regla', e.target.value)
                                }
                            >
                                <option value="informativo">Informativa</option>
                                <option value="oficial_base">
                                    Oficial base
                                </option>
                                <option value="oficial_condicional">
                                    Oficial condicional
                                </option>
                                <option value="comercial_condicional">
                                    Comercial condicional
                                </option>
                            </select>
                        </Field>
                        <Field label="Resumen para el agricultor">
                            <textarea
                                className={inputClass}
                                rows={3}
                                value={form.data.instruccion_resumen}
                                onChange={(e) =>
                                    form.setData(
                                        'instruccion_resumen',
                                        e.target.value,
                                    )
                                }
                            />
                        </Field>
                        <div className="sm:col-span-2">
                            <Field label="Explicación y respaldo">
                                <textarea
                                    className={inputClass}
                                    rows={4}
                                    minLength={10}
                                    required
                                    value={form.data.explicacion}
                                    onChange={(e) =>
                                        form.setData(
                                            'explicacion',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </div>
                        <Field label="Código de etapa">
                            <input
                                className={inputClass}
                                required
                                value={form.data.etapa_codigo}
                                onChange={(e) =>
                                    form.setData('etapa_codigo', e.target.value)
                                }
                            />
                        </Field>
                        <Field label="Nombre de etapa">
                            <input
                                className={inputClass}
                                required
                                value={form.data.etapa_nombre}
                                onChange={(e) =>
                                    form.setData('etapa_nombre', e.target.value)
                                }
                            />
                        </Field>
                        <Field label="Descripción de etapa">
                            <textarea
                                className={inputClass}
                                value={form.data.etapa_descripcion}
                                onChange={(e) =>
                                    form.setData(
                                        'etapa_descripcion',
                                        e.target.value,
                                    )
                                }
                            />
                        </Field>
                        <div className="grid grid-cols-2 gap-3">
                            <Field label="Orden de etapa">
                                <input
                                    type="number"
                                    className={inputClass}
                                    min={1}
                                    max={20}
                                    value={form.data.orden_etapa}
                                    onChange={(e) =>
                                        form.setData(
                                            'orden_etapa',
                                            Number(e.target.value),
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Orden del paso">
                                <input
                                    type="number"
                                    className={inputClass}
                                    min={1}
                                    max={100}
                                    value={form.data.orden_paso}
                                    onChange={(e) =>
                                        form.setData(
                                            'orden_paso',
                                            Number(e.target.value),
                                        )
                                    }
                                />
                            </Field>
                        </div>
                        {claves.map((clave) => (
                            <Field
                                key={clave}
                                label={`${labels[clave]} (separados por comas)`}
                            >
                                <input
                                    className={inputClass}
                                    value={form.data[clave]}
                                    onChange={(e) =>
                                        form.setData(clave, e.target.value)
                                    }
                                />
                            </Field>
                        ))}
                        <p className="text-sm text-slate-600 sm:col-span-2">
                            Una condición vacía aplica a todos los valores de
                            ese campo. Revisa el alcance antes de publicar.
                        </p>
                        <fieldset className="space-y-2">
                            <legend className="mb-2 font-semibold">
                                Dependencias
                            </legend>
                            {dependencias.map((dep) => (
                                <label
                                    key={dep.codigo}
                                    className="flex items-start gap-2 py-1"
                                >
                                    <input
                                        type="checkbox"
                                        checked={form.data.dependencias.includes(
                                            dep.codigo,
                                        )}
                                        onChange={(e) =>
                                            form.setData(
                                                'dependencias',
                                                e.target.checked
                                                    ? [
                                                          ...form.data
                                                              .dependencias,
                                                          dep.codigo,
                                                      ]
                                                    : form.data.dependencias.filter(
                                                          (c) =>
                                                              c !== dep.codigo,
                                                      ),
                                            )
                                        }
                                    />
                                    {dep.codigo}: {dep.nombre}
                                </label>
                            ))}
                        </fieldset>
                        <Field label="Documentos esperados, uno por línea">
                            <textarea
                                rows={5}
                                className={inputClass}
                                value={form.data.evidencias}
                                onChange={(e) =>
                                    form.setData('evidencias', e.target.value)
                                }
                            />
                        </Field>
                        <Field label="Vigente desde">
                            <input
                                type="date"
                                className={inputClass}
                                value={form.data.vigente_desde}
                                onChange={(e) =>
                                    form.setData(
                                        'vigente_desde',
                                        e.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field label="Vigente hasta">
                            <input
                                type="date"
                                className={inputClass}
                                value={form.data.vigente_hasta}
                                onChange={(e) =>
                                    form.setData(
                                        'vigente_hasta',
                                        e.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field label="Costo">
                            <select
                                className={inputClass}
                                value={form.data.costo_tipo}
                                onChange={(e) =>
                                    form.setData('costo_tipo', e.target.value)
                                }
                            >
                                <option value="no_disponible">
                                    No disponible
                                </option>
                                <option value="estimado">Referencial</option>
                            </select>
                        </Field>
                        <Field label="Moneda">
                            <select
                                className={inputClass}
                                value={form.data.moneda}
                                onChange={(e) =>
                                    form.setData('moneda', e.target.value)
                                }
                            >
                                <option value="PEN">PEN</option>
                                <option value="USD">USD</option>
                            </select>
                        </Field>
                        {form.data.costo_tipo === 'estimado' && (
                            <>
                                <Field label="Tipo de cálculo">
                                    <select
                                        className={inputClass}
                                        value={form.data.formula}
                                        onChange={(e) =>
                                            form.setData(
                                                'formula',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="">Monto fijo</option>
                                        <option value="base_mas_hectareas">
                                            Base más hectáreas
                                        </option>
                                    </select>
                                </Field>
                                <Field label="Monto fijo">
                                    <input
                                        type="number"
                                        min={0}
                                        step="0.01"
                                        className={inputClass}
                                        value={form.data.monto_fijo}
                                        onChange={(e) =>
                                            form.setData(
                                                'monto_fijo',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field label="Base">
                                    <input
                                        type="number"
                                        min={0}
                                        step="0.01"
                                        className={inputClass}
                                        value={form.data.base}
                                        onChange={(e) =>
                                            form.setData('base', e.target.value)
                                        }
                                    />
                                </Field>
                                <Field label="Por hectárea">
                                    <input
                                        type="number"
                                        min={0}
                                        step="0.01"
                                        className={inputClass}
                                        value={form.data.por_hectarea}
                                        onChange={(e) =>
                                            form.setData(
                                                'por_hectarea',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </>
                        )}
                        {editable && (
                            <button
                                className={buttonClass}
                                disabled={form.processing}
                            >
                                {form.processing
                                    ? 'Guardando…'
                                    : 'Guardar borrador'}
                            </button>
                        )}
                    </fieldset>
                </form>
            </Section>
            {version && (
                <>
                    <Section title="Crear nueva versión">
                        <form
                            className="flex flex-wrap items-end gap-3"
                            onSubmit={(e) => {
                                e.preventDefault();
                                copia.post(
                                    clonar.url({
                                        requisito: catalogo.id,
                                        version: version.id,
                                    }),
                                );
                            }}
                        >
                            <Field label="Nueva versión">
                                <input
                                    className={inputClass}
                                    required
                                    value={copia.data.version}
                                    onChange={(e) =>
                                        copia.setData('version', e.target.value)
                                    }
                                />
                            </Field>
                            <button
                                className={secondaryClass}
                                disabled={copia.processing}
                            >
                                Copiar a borrador
                            </button>
                        </form>
                    </Section>
                    <Section title="Previsualizar la ruta">
                        <p>
                            La simulación usa la versión guardada y no crea
                            predios ni modifica expedientes.
                        </p>
                        <form
                            className="grid gap-3 sm:grid-cols-3"
                            onSubmit={(e) => {
                                e.preventDefault();
                                simulacion.post(
                                    previewRoute.url({
                                        requisito: catalogo.id,
                                        version: version.id,
                                    }),
                                    { preserveScroll: true },
                                );
                            }}
                        >
                            <Field label="Cultivo">
                                <input
                                    className={inputClass}
                                    value={simulacion.data.cultivo}
                                    onChange={(e) =>
                                        simulacion.setData(
                                            'cultivo',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Variedad">
                                <input
                                    className={inputClass}
                                    value={simulacion.data.variedad}
                                    onChange={(e) =>
                                        simulacion.setData(
                                            'variedad',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Presentación">
                                <select
                                    className={inputClass}
                                    value={simulacion.data.presentacion}
                                    onChange={(e) =>
                                        simulacion.setData(
                                            'presentacion',
                                            e.target.value,
                                        )
                                    }
                                >
                                    <option value="fresco">Fresco</option>
                                    <option value="congelado">Congelado</option>
                                    <option value="procesado">Procesado</option>
                                </select>
                            </Field>
                            <Field label="País destino">
                                <input
                                    className={inputClass}
                                    maxLength={2}
                                    value={simulacion.data.pais_destino_codigo}
                                    onChange={(e) =>
                                        simulacion.setData(
                                            'pais_destino_codigo',
                                            e.target.value.toUpperCase(),
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Perfil comprador">
                                <input
                                    className={inputClass}
                                    value={
                                        simulacion.data.perfil_comprador_codigo
                                    }
                                    onChange={(e) =>
                                        simulacion.setData(
                                            'perfil_comprador_codigo',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Hectáreas">
                                <input
                                    type="number"
                                    min={0.01}
                                    step="0.01"
                                    className={inputClass}
                                    value={simulacion.data.hectareas}
                                    onChange={(e) =>
                                        simulacion.setData(
                                            'hectareas',
                                            Number(e.target.value),
                                        )
                                    }
                                />
                            </Field>
                            <button
                                className={secondaryClass}
                                disabled={
                                    simulacion.processing ||
                                    (editable && form.isDirty)
                                }
                            >
                                Previsualizar guardado
                            </button>
                        </form>
                        {editable && form.isDirty && (
                            <p className="text-sm text-amber-800">
                                Guarda los cambios antes de simular.
                            </p>
                        )}
                        {preview && (
                            <div className="rounded-lg bg-slate-50 p-4">
                                {preview.length === 0 ? (
                                    <p>
                                        No hay reglas aplicables: revisa fuente,
                                        condiciones y dependencias.
                                    </p>
                                ) : (
                                    preview.map((regla) => (
                                        <p key={regla.codigo_tramite}>
                                            {regla.codigo_tramite} ·{' '}
                                            {regla.nombre} ·{' '}
                                            {regla.origen_regla.version}
                                        </p>
                                    ))
                                )}
                            </div>
                        )}
                    </Section>
                    <Section title="Diferencias frente a la versión anterior">
                        <p>
                            Versión anterior:{' '}
                            {version_anterior ?? 'Sin versión activa anterior'}
                        </p>
                        {diferencias.length === 0 ? (
                            <p>Sin diferencias en las reglas comparadas.</p>
                        ) : (
                            diferencias.map((diferencia) => (
                                <details
                                    key={diferencia.campo}
                                    className="py-2"
                                >
                                    <summary className="cursor-pointer font-semibold">
                                        {diferencia.campo.replaceAll('_', ' ')}
                                    </summary>
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        <div>
                                            <strong>Antes</strong>
                                            <pre className="text-xs break-words whitespace-pre-wrap">
                                                {JSON.stringify(
                                                    diferencia.anterior,
                                                    null,
                                                    2,
                                                ) ?? 'Sin valor'}
                                            </pre>
                                        </div>
                                        <div>
                                            <strong>Ahora</strong>
                                            <pre className="text-xs break-words whitespace-pre-wrap">
                                                {JSON.stringify(
                                                    diferencia.nuevo,
                                                    null,
                                                    2,
                                                ) ?? 'Sin valor'}
                                            </pre>
                                        </div>
                                    </div>
                                </details>
                            ))
                        )}
                    </Section>
                    <Section title="Publicación controlada">
                        <p>
                            Publicar una versión reemplaza la versión activa del
                            mismo alcance. Los expedientes existentes se
                            conservan y solo cambian su ruta cuando el
                            agricultor la vuelve a generar.
                        </p>
                        <form
                            className="space-y-3"
                            onSubmit={(e) => e.preventDefault()}
                        >
                            <Field label="Motivo de publicación o retiro">
                                <textarea
                                    className={inputClass}
                                    minLength={5}
                                    value={publicacion.data.motivo}
                                    onChange={(e) =>
                                        publicacion.setData(
                                            'motivo',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Tu contraseña para confirmar">
                                <input
                                    type="password"
                                    autoComplete="current-password"
                                    className={inputClass}
                                    value={publicacion.data.current_password}
                                    onChange={(e) =>
                                        publicacion.setData(
                                            'current_password',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <div className="flex flex-wrap gap-3">
                                {[
                                    'borrador',
                                    'pendiente_confirmacion',
                                ].includes(version.estado_catalogo) && (
                                    <button
                                        className={buttonClass}
                                        disabled={
                                            publicacion.processing ||
                                            !previsualizada ||
                                            (editable && form.isDirty)
                                        }
                                        onClick={() =>
                                            confirmar(
                                                '¿Publicar esta versión y reemplazar el alcance anterior?',
                                                () => {
                                                    publicacion.patch(
                                                        publicar.url({
                                                            requisito:
                                                                catalogo.id,
                                                            version: version.id,
                                                        }),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                },
                                            )
                                        }
                                    >
                                        Publicar versión
                                    </button>
                                )}
                                {version.estado_catalogo === 'activo' && (
                                    <button
                                        className={secondaryClass}
                                        disabled={publicacion.processing}
                                        onClick={() =>
                                            confirmar(
                                                '¿Deshabilitar esta versión sin borrar los expedientes?',
                                                () => {
                                                    publicacion.patch(
                                                        deshabilitar.url({
                                                            requisito:
                                                                catalogo.id,
                                                            version: version.id,
                                                        }),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                },
                                            )
                                        }
                                    >
                                        Deshabilitar versión
                                    </button>
                                )}
                            </div>
                        </form>
                    </Section>
                </>
            )}
            {dialogo}
        </Workspace>
    );
}

export default function Version(props: Parameters<typeof Editor>[0]) {
    return (
        <Editor
            key={props.version?.id ?? `nuevo-${props.catalogo.id}`}
            {...props}
        />
    );
}
