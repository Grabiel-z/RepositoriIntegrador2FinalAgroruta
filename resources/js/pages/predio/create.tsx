import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { ArrowLeft, Sprout } from 'lucide-react';
import {
    Field,
    inputClass,
    buttonClass,
    secondaryClass,
} from '@/components/gestion';

type PredioData = {
    id: number;
    nombre_unidad: string;
    cultivo: string;
    variedad: string;
    nombre_cientifico?: string | null;
    presentacion?: string;
    uso_producto?: string;
    hectareas: number | string;
    departamento: string;
    provincia: string;
    distrito: string;
    mercado_destino: string;
    pais_destino_codigo?: string | null;
    campana?: string | null;
    perfil_comprador?: string;
    perfil_comprador_codigo?: string | null;
    partida_arancelaria?: string | null;
};
type Unidad = {
    id: number;
    nombre: string;
    departamento: string;
    provincia: string;
    distrito: string;
};
type Impacto = {
    nuevos: string[];
    revisar: string[];
    anteriores: string[];
    total: number;
};
const crops: Record<string, { scientificName: string; varieties: string[] }> = {
    Mango: {
        scientificName: 'Mangifera indica',
        varieties: ['Kent', 'Haden', 'Tommy Atkins', 'Edward'],
    },
    Palto: {
        scientificName: 'Persea americana',
        varieties: ['Hass', 'Fuerte', 'Zutano', 'Maluma'],
    },
    Uva: {
        scientificName: 'Vitis vinifera',
        varieties: [
            'Red Globe',
            'Sweet Globe',
            'Autumn Crisp',
            'Crimson Seedless',
        ],
    },
    Arándano: {
        scientificName: 'Vaccinium corymbosum',
        varieties: ['Ventura', 'Biloxi', 'Sekoya Pop', 'Rocío'],
    },
    Espárrago: {
        scientificName: 'Asparagus officinalis',
        varieties: ['UC 157 F1', 'Early California'],
    },
    Banano: {
        scientificName: 'Musa acuminata',
        varieties: ['Cavendish', 'Orgánico de exportación'],
    },
    Granada: {
        scientificName: 'Punica granatum',
        varieties: ['Wonderful', 'Acco'],
    },
    Cítricos: {
        scientificName: 'Citrus spp.',
        varieties: ['Mandarina', 'Limón', 'Naranja'],
    },
    Café: {
        scientificName: 'Coffea arabica',
        varieties: ['Caturra', 'Bourbon', 'Catimor'],
    },
    Cacao: {
        scientificName: 'Theobroma cacao',
        varieties: ['Cacao fino de aroma', 'CCN-51'],
    },
    'Café / Cacao': {
        scientificName: 'Coffea arabica / Theobroma cacao',
        varieties: ['Café Arábica', 'Cacao Fino de Aroma'],
    },
};

const destinationCodes: Record<string, string> = {
    'Estados Unidos': 'US',
    'Reino Unido': 'GB',
    'Unión Europea': 'EU',
    Canadá: 'CA',
    Chile: 'CL',
    China: 'CN',
    Japón: 'JP',
    'Corea del Sur': 'KR',
    'Mercado nacional': 'PE',
};

const marketValues: Record<string, string> = {
    'Estados Unidos': 'USA - Estados Unidos (USDA / APHIS)',
    'Reino Unido': 'Unión Europea & Reino Unido (Tesco / Supermercados Retail)',
    'Unión Europea':
        'Unión Europea (Pacto Verde & Reglamento EUDR Deforestación)',
    Canadá: 'Canadá (consulta oficial por producto y provincia de ingreso)',
    Chile: 'Chile (consulta oficial fitosanitaria por producto)',
    China: 'China (consulta oficial por producto, protocolo y planta)',
    Japón: 'Japón (consulta oficial fitosanitaria por producto)',
    'Corea del Sur':
        'Corea del Sur (consulta oficial fitosanitaria por producto)',
    'Mercado nacional': 'Mercado Nacional / Tránsito Frontera (SENASA)',
};

const buyerProfiles: Record<string, { value: string; code: string }> = {
    'Importador comercial': {
        value: 'Importador comercial estadounidense',
        code: 'US_IMPORTER',
    },
    'Supermercado del Reino Unido': {
        value: 'Supermercado Británico Tesco (GLOBALG.A.P. IFA v6 + GRASP + TESCO Nurture)',
        code: 'UK_RETAIL',
    },
    'Cadena sostenible de Europa': {
        value: 'Cadena Europea Ética y Sostenible (GLOBALG.A.P. + SMETA Sedex + Rainforest Alliance)',
        code: 'EU_SUSTAINABLE',
    },
    'Comercializador nacional': {
        value: 'Comercializador frontera',
        code: 'NATIONAL',
    },
};

export default function Cultivo({
    predio,
    nuevo = true,
    unidades = [],
    unidad_id,
}: {
    predio?: PredioData | null;
    nuevo?: boolean;
    unidades?: Unidad[];
    unidad_id?: number | null;
}) {
    const form = useForm({
        nombre_unidad: predio?.nombre_unidad ?? '',
        cultivo: predio?.cultivo ?? 'Mango',
        variedad: predio?.variedad ?? 'Edward',
        nombre_cientifico: predio?.nombre_cientifico ?? 'Mangifera indica',
        hectareas: String(predio?.hectareas ?? ''),
        departamento: predio?.departamento ?? 'Piura',
        provincia: predio?.provincia ?? 'Morropón',
        distrito: predio?.distrito ?? '',
        mercado_destino:
            predio?.mercado_destino ?? marketValues['Estados Unidos'],
        pais_destino_codigo: predio?.pais_destino_codigo ?? 'US',
        perfil_comprador:
            predio?.perfil_comprador ??
            buyerProfiles['Importador comercial'].value,
        perfil_comprador_codigo:
            predio?.perfil_comprador_codigo ?? 'US_IMPORTER',
        campana:
            predio?.campana ??
            `${new Date().getFullYear()}/${new Date().getFullYear() + 1}`,
        presentacion: predio?.presentacion ?? 'fresco',
        uso_producto: predio?.uso_producto ?? 'consumo',
        partida_arancelaria: predio?.partida_arancelaria ?? '',
        unidad_productiva_id: String(unidad_id ?? ''),
        nuevo,
        confirmar_cambio: false,
        archivar_anterior: false,
        operacion: crypto.randomUUID(),
    });
    const [impacto, setImpacto] = useState<Impacto | null>(null);
    const [calculando, setCalculando] = useState(false);
    const [errorPreview, setErrorPreview] = useState('');
    const alcance = [
        'cultivo',
        'variedad',
        'campana',
        'mercado_destino',
        'pais_destino_codigo',
        'perfil_comprador',
        'perfil_comprador_codigo',
        'presentacion',
        'uso_producto',
        'partida_arancelaria',
    ] as const;
    const cambio =
        !nuevo &&
        !!predio &&
        alcance.some(
            (k) => String(form.data[k] ?? '') !== String(predio[k] ?? ''),
        );
    const firma = JSON.stringify(alcance.map((k) => form.data[k]));
    const firmaActual = useRef(firma);
    useEffect(() => {
        firmaActual.current = firma;
        setImpacto(null);
        form.setData('confirmar_cambio', false);
    }, [firma]);
    const cultivo = crops[form.data.cultivo];
    async function comparar() {
        const consultada = firma;
        setCalculando(true);
        setErrorPreview('');
        try {
            const csrf = document.cookie
                .split('; ')
                .find((c) => c.startsWith('XSRF-TOKEN='))
                ?.slice(11);
            const res = await fetch(`/predio/${predio?.id}/preview`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': decodeURIComponent(csrf ?? ''),
                },
                body: JSON.stringify(form.data),
            });
            if (!res.ok)
                throw new Error(
                    'Completa los datos del cultivo e intenta nuevamente.',
                );
            const resultado = (await res.json()) as Impacto;
            if (firmaActual.current === consultada) setImpacto(resultado);
        } catch (e) {
            setErrorPreview(
                e instanceof Error ? e.message : 'No se pudo comparar.',
            );
        } finally {
            setCalculando(false);
        }
    }
    return (
        <>
            <Head title={nuevo ? 'Nueva ruta' : 'Editar cultivo'} />
            <main className="mx-auto max-w-3xl space-y-6 px-4 py-6 sm:p-8">
                <Link
                    href="/mis-rutas"
                    className="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-emerald-800"
                >
                    <ArrowLeft className="size-4" />
                    Mis rutas
                </Link>
                <header>
                    <h1 className="text-2xl font-bold sm:text-3xl">
                        {nuevo
                            ? 'Nueva ruta de exportación'
                            : 'Edita los datos de tu ruta'}
                    </h1>
                    <p className="mt-2 text-sm text-slate-600">
                        {nuevo
                            ? 'Elige un predio y cultivo. Tus otras rutas seguirán disponibles.'
                            : 'Si cambias de cultivo, campaña o destino, guardaremos una nueva versión y conservaremos tu historial.'}
                    </p>
                </header>
                <form
                    className="space-y-5"
                    onSubmit={(e) => {
                        e.preventDefault();
                        if (nuevo) form.post('/predio');
                        else form.patch(`/predio/${predio?.id}`);
                    }}
                >
                    {!!Object.keys(form.errors).length && (
                        <div
                            role="alert"
                            className="rounded-xl bg-red-50 p-4 text-sm text-red-800"
                        >
                            <strong>Revisa los datos:</strong>
                            <ul className="mt-2 list-inside list-disc">
                                {Object.entries(form.errors).map(([k, v]) => (
                                    <li key={k}>{v}</li>
                                ))}
                            </ul>
                        </div>
                    )}
                    <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                        <h2 className="flex items-center gap-2 font-bold">
                            <Sprout className="size-5 text-emerald-700" />
                            Tu predio y cultivo
                        </h2>
                        {nuevo && unidades.length > 0 && (
                            <Field label="¿En qué predio trabajarás?">
                                <select
                                    className={inputClass}
                                    value={form.data.unidad_productiva_id}
                                    onChange={(e) => {
                                        const u = unidades.find(
                                            (u) =>
                                                String(u.id) === e.target.value,
                                        );
                                        form.setData((d) => ({
                                            ...d,
                                            unidad_productiva_id:
                                                e.target.value,
                                            ...(u
                                                ? {
                                                      nombre_unidad: u.nombre,
                                                      departamento:
                                                          u.departamento,
                                                      provincia: u.provincia,
                                                      distrito: u.distrito,
                                                  }
                                                : { nombre_unidad: '' }),
                                        }));
                                    }}
                                >
                                    <option value="">
                                        Registrar otro predio
                                    </option>
                                    {unidades.map((u) => (
                                        <option key={u.id} value={u.id}>
                                            {u.nombre} · {u.distrito}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        )}
                        <Field label="Nombre del predio">
                            <input
                                className={inputClass}
                                required
                                maxLength={255}
                                value={form.data.nombre_unidad}
                                readOnly={
                                    nuevo && !!form.data.unidad_productiva_id
                                }
                                onChange={(e) =>
                                    form.setData(
                                        'nombre_unidad',
                                        e.target.value,
                                    )
                                }
                                placeholder="Ej. Parcela Los Algarrobos"
                            />
                        </Field>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Cultivo">
                                <select
                                    className={inputClass}
                                    value={form.data.cultivo}
                                    onChange={(e) => {
                                        const c = crops[e.target.value];
                                        form.setData((d) => ({
                                            ...d,
                                            cultivo: e.target.value,
                                            variedad: c.varieties[0],
                                            nombre_cientifico: c.scientificName,
                                        }));
                                    }}
                                >
                                    {!cultivo && (
                                        <option>{form.data.cultivo}</option>
                                    )}
                                    {Object.keys(crops).map((c) => (
                                        <option key={c}>{c}</option>
                                    ))}
                                </select>
                            </Field>
                            <Field label="Variedad">
                                <input
                                    list="variedades"
                                    className={inputClass}
                                    required
                                    maxLength={100}
                                    value={form.data.variedad}
                                    onChange={(e) =>
                                        form.setData('variedad', e.target.value)
                                    }
                                />
                                <datalist id="variedades">
                                    {cultivo?.varieties.map((v) => (
                                        <option key={v} value={v} />
                                    ))}
                                </datalist>
                            </Field>
                            <Field label="Área del cultivo (hectáreas)">
                                <input
                                    className={inputClass}
                                    required
                                    type="number"
                                    min="0.01"
                                    max="9999.99"
                                    step="0.01"
                                    value={form.data.hectareas}
                                    onChange={(e) =>
                                        form.setData(
                                            'hectareas',
                                            e.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field label="Campaña">
                                <input
                                    className={inputClass}
                                    required
                                    maxLength={20}
                                    placeholder="2026/2027"
                                    value={form.data.campana}
                                    onChange={(e) =>
                                        form.setData('campana', e.target.value)
                                    }
                                />
                            </Field>
                        </div>
                        <details>
                            <summary className="min-h-11 cursor-pointer py-3 text-sm font-semibold text-emerald-800">
                                Ubicación y datos del producto
                            </summary>
                            <div className="grid gap-4 pt-3 sm:grid-cols-2">
                                {(['departamento', 'provincia'] as const).map(
                                    (k) => (
                                        <Field
                                            key={k}
                                            label={
                                                {
                                                    departamento:
                                                        'Departamento',
                                                    provincia: 'Provincia',
                                                    distrito: 'Distrito',
                                                }[k]
                                            }
                                        >
                                            <input
                                                className={inputClass}
                                                maxLength={100}
                                                value={form.data[k]}
                                                readOnly={
                                                    nuevo &&
                                                    !!form.data
                                                        .unidad_productiva_id
                                                }
                                                onChange={(e) =>
                                                    form.setData(
                                                        k,
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                    ),
                                )}
                                <Field label="Nombre científico">
                                    <input
                                        className={inputClass}
                                        maxLength={150}
                                        value={form.data.nombre_cientifico}
                                        onChange={(e) =>
                                            form.setData(
                                                'nombre_cientifico',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field label="Presentación">
                                    <select
                                        className={inputClass}
                                        value={form.data.presentacion}
                                        onChange={(e) =>
                                            form.setData(
                                                'presentacion',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="fresco">Fresco</option>
                                        <option value="congelado">
                                            Congelado
                                        </option>
                                        <option value="procesado">
                                            Procesado
                                        </option>
                                    </select>
                                </Field>
                                <Field label="Uso del producto">
                                    <select
                                        className={inputClass}
                                        value={form.data.uso_producto}
                                        onChange={(e) =>
                                            form.setData(
                                                'uso_producto',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="consumo">Consumo</option>
                                        <option value="industria">
                                            Industria
                                        </option>
                                        <option value="propagacion">
                                            Propagación
                                        </option>
                                    </select>
                                </Field>
                                <Field label="Partida arancelaria (opcional)">
                                    <input
                                        className={inputClass}
                                        maxLength={20}
                                        value={form.data.partida_arancelaria}
                                        onChange={(e) =>
                                            form.setData(
                                                'partida_arancelaria',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </div>
                        </details>
                        {
                            <Field label="Distrito del predio">
                                <input
                                    className={inputClass}
                                    required
                                    maxLength={100}
                                    value={form.data.distrito}
                                    onChange={(e) =>
                                        form.setData('distrito', e.target.value)
                                    }
                                    placeholder="Escribe el distrito"
                                />
                            </Field>
                        }
                    </section>
                    <section className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
                        <h2 className="font-bold">Tu mercado</h2>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Destino">
                                <select
                                    className={inputClass}
                                    value={form.data.mercado_destino}
                                    onChange={(e) => {
                                        const etiqueta =
                                            Object.keys(marketValues).find(
                                                (k) =>
                                                    marketValues[k] ===
                                                    e.target.value,
                                            ) ?? '';
                                        form.setData((d) => ({
                                            ...d,
                                            mercado_destino: e.target.value,
                                            pais_destino_codigo:
                                                destinationCodes[etiqueta] ??
                                                '',
                                        }));
                                    }}
                                >
                                    {!Object.values(marketValues).includes(
                                        form.data.mercado_destino,
                                    ) && (
                                        <option>
                                            {form.data.mercado_destino}
                                        </option>
                                    )}
                                    {Object.entries(marketValues).map(
                                        ([k, v]) => (
                                            <option key={k} value={v}>
                                                {k}
                                            </option>
                                        ),
                                    )}
                                </select>
                            </Field>
                            <Field label="Tipo de comprador">
                                <select
                                    className={inputClass}
                                    value={form.data.perfil_comprador}
                                    onChange={(e) => {
                                        const p = Object.values(
                                            buyerProfiles,
                                        ).find(
                                            (p) => p.value === e.target.value,
                                        );
                                        form.setData((d) => ({
                                            ...d,
                                            perfil_comprador: e.target.value,
                                            perfil_comprador_codigo:
                                                p?.code ?? '',
                                        }));
                                    }}
                                >
                                    {!Object.values(buyerProfiles).some(
                                        (p) =>
                                            p.value ===
                                            form.data.perfil_comprador,
                                    ) && (
                                        <option>
                                            {form.data.perfil_comprador}
                                        </option>
                                    )}
                                    {Object.entries(buyerProfiles).map(
                                        ([k, v]) => (
                                            <option key={k} value={v.value}>
                                                {k}
                                            </option>
                                        ),
                                    )}
                                </select>
                            </Field>
                        </div>
                    </section>
                    {cambio && (
                        <section className="space-y-4 rounded-2xl border border-amber-200 bg-amber-50 p-5">
                            <h2 className="font-bold">
                                Antes de cambiar tu ruta
                            </h2>
                            <p className="text-sm">
                                Se conservará {predio?.cultivo}{' '}
                                {predio?.variedad} (
                                {predio?.campana ?? 'campaña anterior'}). La
                                nueva versión comenzará sin trasladar pasos
                                completados ni documentos automáticamente.
                            </p>
                            <button
                                type="button"
                                className={secondaryClass}
                                disabled={calculando}
                                onClick={() => void comparar()}
                            >
                                {calculando
                                    ? 'Comparando…'
                                    : 'Ver qué requisitos cambian'}
                            </button>
                            {errorPreview && (
                                <p
                                    role="alert"
                                    className="text-sm text-red-800"
                                >
                                    {errorPreview}
                                </p>
                            )}
                            {impacto && (
                                <div className="space-y-3 text-sm">
                                    {(
                                        [
                                            ['nuevos', 'Pasos nuevos'],
                                            [
                                                'revisar',
                                                'Pasos que deben revisarse para el nuevo alcance',
                                            ],
                                            [
                                                'anteriores',
                                                'Pasos que quedan en el historial anterior',
                                            ],
                                        ] as const
                                    ).map(([k, t]) => (
                                        <div key={k}>
                                            <strong>{t}</strong>
                                            <ul className="mt-1 list-inside list-disc">
                                                {impacto[k].length ? (
                                                    impacto[k].map((n) => (
                                                        <li key={n}>{n}</li>
                                                    ))
                                                ) : (
                                                    <li>Ninguno</li>
                                                )}
                                            </ul>
                                        </div>
                                    ))}
                                    {!impacto.total && (
                                        <p>
                                            Esta combinación necesita revisión
                                            del equipo; no tiene requisitos
                                            publicados aplicables.
                                        </p>
                                    )}
                                    <label className="flex min-h-11 items-start gap-3">
                                        <input
                                            type="checkbox"
                                            className="mt-1"
                                            required
                                            checked={form.data.confirmar_cambio}
                                            onChange={(e) =>
                                                form.setData(
                                                    'confirmar_cambio',
                                                    e.target.checked,
                                                )
                                            }
                                        />
                                        <span>
                                            Confirmo crear la nueva versión y
                                            conservar el historial.
                                        </span>
                                    </label>
                                    <label className="flex min-h-11 items-start gap-3">
                                        <input
                                            type="checkbox"
                                            className="mt-1"
                                            checked={
                                                form.data.archivar_anterior
                                            }
                                            onChange={(e) =>
                                                form.setData(
                                                    'archivar_anterior',
                                                    e.target.checked,
                                                )
                                            }
                                        />
                                        <span>
                                            Archivar la ruta anterior. Podré
                                            consultarla y recuperarla después.
                                        </span>
                                    </label>
                                </div>
                            )}
                        </section>
                    )}
                    <div className="flex flex-wrap gap-3">
                        <button
                            className={buttonClass}
                            disabled={
                                form.processing ||
                                (cambio &&
                                    (!impacto || !form.data.confirmar_cambio))
                            }
                        >
                            {form.processing
                                ? 'Guardando…'
                                : cambio
                                  ? 'Crear nueva versión'
                                  : nuevo
                                    ? 'Crear mi ruta'
                                    : 'Guardar cambios'}
                        </button>
                        <Link className={secondaryClass} href="/mis-rutas">
                            Cancelar
                        </Link>
                    </div>
                    <p className="text-xs text-slate-500">
                        La información disponible depende del cultivo y destino.
                        La ruta organiza tu preparación y no emite aprobaciones
                        oficiales.
                    </p>
                </form>
            </main>
        </>
    );
}
