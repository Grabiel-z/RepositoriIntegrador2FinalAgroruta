import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import {
    Workspace,
    Section,
    Field,
    inputClass,
    buttonClass,
    secondaryClass,
} from '@/components/gestion';
import SelectorAdjuntos from '@/components/selector-adjuntos';
import type { ArchivoDisponible, PrioridadCaso } from '@/types/soporte';
type Contexto = {
    tipo: 'requisito' | 'certificacion' | 'exportacion';
    id: number;
    predio_id?: number | null;
    nombre: string;
    cultivo?: string | null;
    variedad?: string | null;
    campana?: string | null;
    etiqueta?: string;
    guia?: string | null;
};
export default function Crear({
    archivos,
    contexto,
    contextos = [],
}: {
    archivos: ArchivoDisponible[];
    contexto: Contexto | null;
    contextos?: Contexto[];
}) {
    const [actual, setActual] = useState(contexto);
    const form = useForm({
        tema:
            contexto?.tipo === 'exportacion'
                ? 'requisito'
                : (contexto?.tipo ?? 'app'),
        prioridad: 'media' as PrioridadCaso,
        asunto: '',
        cuerpo: '',
        predio_id: contexto?.tipo === 'exportacion' ? contexto.id : null,
        requisito_roadmap_id:
            contexto?.tipo === 'requisito' ? contexto.id : null,
        certificacion_id:
            contexto?.tipo === 'certificacion' ? contexto.id : null,
        documentos: [] as string[],
        archivos: [] as File[],
        consentimiento: false,
        identificador_envio: crypto.randomUUID(),
    });
    const opciones = [
        ...(contexto?.tipo === 'requisito' ? [contexto] : []),
        ...contextos,
    ];
    const adjuntos = form.data.documentos.length + form.data.archivos.length;
    function cambiar(v: string) {
        const c = opciones.find((c) => `${c.tipo}:${c.id}` === v) ?? null;
        setActual(c);
        form.setData((d) => ({
            ...d,
            tema: c?.tipo === 'exportacion' ? 'requisito' : (c?.tipo ?? 'app'),
            predio_id: c?.tipo === 'exportacion' ? c.id : null,
            requisito_roadmap_id: c?.tipo === 'requisito' ? c.id : null,
            certificacion_id: c?.tipo === 'certificacion' ? c.id : null,
        }));
    }
    return (
        <Workspace
            title="Pedir ayuda"
            description="Escribe tu consulta. Puedes adjuntar archivos aquí mismo."
            actions={
                <Link href="/ayuda/solicitudes" className={secondaryClass}>
                    Mis conversaciones
                </Link>
            }
        >
            <div className="max-w-3xl">
                <Section>
                    <form
                        className="space-y-5"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.transform((d) => ({
                                ...d,
                                asunto:
                                    d.asunto.trim() ||
                                    (actual
                                        ? `Ayuda: ${actual.nombre}`.slice(
                                              0,
                                              150,
                                          )
                                        : d.cuerpo.trim().slice(0, 80)),
                            }));
                            form.post('/ayuda/solicitudes');
                        }}
                    >
                        <Field label="¿Sobre qué necesitas ayuda?">
                            <select
                                className={inputClass}
                                value={
                                    actual ? `${actual.tipo}:${actual.id}` : ''
                                }
                                onChange={(e) => cambiar(e.target.value)}
                            >
                                <option value="">Consulta general</option>
                                {opciones.map((c) => (
                                    <option
                                        key={`${c.tipo}:${c.id}`}
                                        value={`${c.tipo}:${c.id}`}
                                    >
                                        {c.etiqueta ??
                                            [c.cultivo, c.variedad, c.nombre]
                                                .filter(Boolean)
                                                .join(' · ')}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        {actual && (
                            <div className="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-950">
                                <strong>{actual.nombre}</strong>
                                <p className="mt-1">
                                    {[
                                        actual.cultivo,
                                        actual.variedad,
                                        actual.campana,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </p>
                                {actual.guia && (
                                    <details className="mt-2">
                                        <summary className="cursor-pointer font-semibold">
                                            Ver orientación de este paso
                                        </summary>
                                        <p className="mt-2">{actual.guia}</p>
                                    </details>
                                )}
                            </div>
                        )}
                        <Field label="¿Qué necesitas?">
                            <textarea
                                className={inputClass}
                                rows={5}
                                required
                                minLength={10}
                                maxLength={3000}
                                value={form.data.cuerpo}
                                onChange={(e) =>
                                    form.setData('cuerpo', e.target.value)
                                }
                                placeholder="Cuéntanos tu duda o el problema que encontraste."
                            />
                        </Field>
                        <Field label="Prioridad">
                            <select
                                className={inputClass}
                                value={form.data.prioridad}
                                onChange={(e) =>
                                    form.setData(
                                        'prioridad',
                                        e.target.value as PrioridadCaso,
                                    )
                                }
                            >
                                <option value="baja">Baja</option>
                                <option value="media">Media</option>
                                <option value="alta">Alta</option>
                                <option value="critica">Crítica</option>
                            </select>
                        </Field>
                        <details>
                            <summary className="min-h-11 cursor-pointer py-3 text-sm font-semibold text-emerald-800">
                                Asunto y tema de la consulta
                            </summary>
                            <div className="space-y-3 pt-2">
                                <Field label="Asunto (opcional)">
                                    <input
                                        className={inputClass}
                                        maxLength={150}
                                        value={form.data.asunto}
                                        onChange={(e) =>
                                            form.setData(
                                                'asunto',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Lo completaremos con tu consulta"
                                    />
                                </Field>
                                <Field label="Tema">
                                    <select
                                        className={inputClass}
                                        value={form.data.tema}
                                        onChange={(e) =>
                                            form.setData('tema', e.target.value)
                                        }
                                    >
                                        <option value="app">
                                            Uso de AgroRuta
                                        </option>
                                        <option value="requisito">
                                            Requisitos
                                        </option>
                                        <option value="documentos">
                                            Documentos
                                        </option>
                                        <option value="certificacion">
                                            Certificación
                                        </option>
                                        <option value="otro">Otro</option>
                                    </select>
                                </Field>
                            </div>
                        </details>
                        <SelectorAdjuntos
                            archivos={archivos}
                            seleccionados={form.data.documentos}
                            nuevos={form.data.archivos}
                            predioId={
                                actual?.tipo === 'exportacion'
                                    ? actual.id
                                    : actual?.predio_id
                            }
                            onSeleccion={(v) => form.setData('documentos', v)}
                            onNuevos={(v) => form.setData('archivos', v)}
                        />
                        {adjuntos > 0 && (
                            <label className="flex items-start gap-3 rounded-xl bg-amber-50 p-4 text-sm">
                                <input
                                    type="checkbox"
                                    className="mt-1"
                                    required
                                    checked={form.data.consentimiento}
                                    onChange={(e) =>
                                        form.setData(
                                            'consentimiento',
                                            e.target.checked,
                                        )
                                    }
                                />
                                <span>
                                    Autorizo al asesor asignado a consultar
                                    estos {adjuntos} documentos. Puedo retirar
                                    el acceso; las copias ya descargadas no se
                                    eliminan.
                                </span>
                            </label>
                        )}
                        {form.progress && (
                            <p role="status" className="text-sm">
                                Enviando archivos: {form.progress.percentage}%
                            </p>
                        )}
                        <button
                            className={buttonClass}
                            disabled={form.processing}
                        >
                            {form.processing ? 'Enviando…' : 'Enviar consulta'}
                        </button>
                        <p className="text-xs text-slate-500">
                            Solo se comparten los documentos elegidos. La
                            orientación no emite certificados ni aprueba
                            trámites.
                        </p>
                    </form>
                </Section>
            </div>
        </Workspace>
    );
}
