import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BadgeCheck,
    Check,
    ClipboardCheck,
    FileCheck2,
    FolderOpen,
    Handshake,
    Leaf,
    LifeBuoy,
    LockKeyhole,
    Map,
    ShieldCheck,
    Sprout,
    Tractor,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, home, login, register } from '@/routes';

const servicios = [
    {
        icono: FileCheck2,
        titulo: 'Reportes en PDF y Excel',
        texto: 'Consolida avances, pendientes y metadatos de evidencias por predio, certificación y período. Las organizaciones consultan únicamente los datos autorizados.',
    },
    {
        icono: ClipboardCheck,
        titulo: 'Avances y alertas de vigencia',
        texto: 'Consulta indicadores por predio, tiempos registrados y documentos próximos a vencer. Las estimaciones aparecen cuando existe historial comparable suficiente.',
    },
    {
        icono: FolderOpen,
        titulo: 'Carga rápida de evidencias',
        texto: 'Selecciona varios archivos, confirma sus destinos y sigue el progreso. Puedes conservar pendientes en tu dispositivo para recuperarlos al volver.',
    },
    {
        icono: Tractor,
        titulo: 'Un perfil para tu predio',
        texto: 'Registra tu cultivo, variedad, hectáreas y destino. Mantén los datos de tu unidad productiva en un solo lugar.',
    },
    {
        icono: Map,
        titulo: 'Una ruta para orientarte',
        texto: 'Consulta pasos, dependencias y fuentes de los requisitos disponibles para tu perfil. Revisa qué puedes preparar primero.',
    },
    {
        icono: FolderOpen,
        titulo: 'Tus documentos organizados',
        texto: 'Guarda copias privadas por requisito o certificación, registra sus fechas y vuelve a descargarlas cuando las necesites.',
    },
    {
        icono: LifeBuoy,
        titulo: 'Ayuda con seguimiento',
        texto: 'Envía una consulta, conversa con el asesor asignado y comparte solo los documentos que autorices para ese caso.',
    },
];

const certificaciones = [
    {
        nombre: 'BPA – SENASA',
        categoria: 'Buenas prácticas del predio',
        icono: ShieldCheck,
        finalidad:
            'Reconoce buenas prácticas agrícolas orientadas a reducir riesgos de contaminación y cuidar la producción de alimentos.',
        ayuda: 'Organizas datos del predio, capacitación, registros de prácticas, solicitud de verificación y evidencias para atender observaciones.',
        nota: 'El sello de BPA es voluntario. La verificación y su emisión corresponden a SENASA.',
        fuente: 'https://www.gob.pe/institucion/senasa/campa%C3%B1as/129101-sello-de-buenas-practicas-agricolas-bpa-del-senasa',
    },
    {
        nombre: 'Producción Orgánica',
        categoria: 'Producción con normas orgánicas',
        icono: Sprout,
        finalidad:
            'Acredita que la producción cumple las normas orgánicas aplicables. La certificación respalda la condición orgánica del producto.',
        ayuda: 'Reúnes registros de manejo, insumos, trazabilidad, inspección y acciones correctivas en una ruta de preparación documental.',
        nota: 'Confirma el alcance y las normas del mercado de destino con una entidad certificadora autorizada.',
        fuente: 'https://www.gob.pe/institucion/senasa/campa%C3%B1as/11030-produccion-organica',
    },
    {
        nombre: 'GLOBALG.A.P. IFA',
        categoria: 'Producción responsable para compradores',
        icono: ClipboardCheck,
        finalidad:
            'Evalúa prácticas de producción de frutas y hortalizas: inocuidad, ambiente, trazabilidad y salud, seguridad y bienestar de los trabajadores.',
        ayuda: 'Ordenas tu autoevaluación, registros agrícolas, evidencias de prácticas y documentos de auditoría para presentarlos al organismo certificador.',
        nota: 'Puede ser solicitado por un comprador. No sustituye los requisitos fitosanitarios de exportación.',
        fuente: 'https://globalgap.org/what-we-offer/solutions/ifa-fruit-and-vegetables/',
    },
    {
        nombre: 'Fairtrade',
        categoria: 'Comercio justo y criterios sociales',
        icono: Handshake,
        finalidad:
            'Establece criterios de comercio justo, organización y condiciones sociales, además de estándares específicos para los productos elegibles.',
        ayuda: 'Agrupas evidencias de los criterios aplicables, documentación organizativa, registros y acciones correctivas para preparar la evaluación externa.',
        nota: 'No todos los productores individuales son elegibles. Algunas modalidades requieren una organización de productores; confirma tu caso antes de iniciar.',
        fuente: 'https://www.fairtrade.net/en/why-fairtrade/how-we-do-it/standards/who-we-have-standards-for/standards-for-small-scale-producer-organisations.html',
    },
    {
        nombre: 'Rainforest Alliance',
        categoria: 'Agricultura y sostenibilidad',
        icono: Leaf,
        finalidad:
            'Promueve prácticas agrícolas sostenibles, protección de biodiversidad, derechos humanos y resiliencia frente al cambio climático.',
        ayuda: 'Organizas documentos del alcance, archivos geográficos de la finca, registros ambientales y sociales, auditorías y acciones de mejora.',
        nota: 'La disponibilidad depende del cultivo y del alcance. La certificación requiere evaluación por un ente autorizado.',
        fuente: 'https://www.rainforest-alliance.org/for-business/certification/sustainable-agriculture-certification/',
    },
];

const pasos = [
    {
        titulo: 'Crea tu cuenta',
        texto: 'Ingresa como agricultor y registra los datos de tu predio.',
    },
    {
        titulo: 'Elige qué preparar',
        texto: 'Revisa tu ruta de exportación o inicia una guía de certificación.',
    },
    {
        titulo: 'Organiza tu evidencia',
        texto: 'Guarda documentos y marca tu avance de preparación.',
    },
    {
        titulo: 'Consulta tus dudas',
        texto: 'Pide orientación al equipo y sigue la respuesta desde tu cuenta.',
    },
];

const preguntas = [
    {
        pregunta: '¿AgroRuta me entrega el certificado?',
        respuesta:
            'AgroRuta te ayuda a preparar y ordenar tu expediente. La auditoría, evaluación y emisión corresponden a SENASA o a la entidad certificadora competente. El porcentaje de avance indica documentos organizados, no una certificación aprobada.',
    },
    {
        pregunta: '¿Tengo que obtener las cinco certificaciones?',
        respuesta:
            'La elección depende de tu producto, comprador, mercado y elegibilidad. Son guías de preparación disponibles; no una lista de obligaciones para todos los agricultores. Confirma qué necesitas antes de iniciar un trámite.',
    },
    {
        pregunta: '¿Puedo usar la app como agricultor individual?',
        respuesta:
            'Sí. Tu cuenta, predio y expediente son personales. Puedes pedir ayuda aunque todavía no hayas registrado un predio. La elegibilidad de cada certificación se revisa por separado.',
    },
    {
        pregunta: '¿Quién puede ver mis documentos?',
        respuesta:
            'Tus archivos permanecen privados en tu expediente. En una solicitud de soporte puedes autorizar al asesor asignado a descargar hasta tres documentos concretos y retirar ese permiso. Compartir un archivo no abre todo tu expediente.',
    },
    {
        pregunta: '¿La app cubre cualquier cultivo y destino?',
        respuesta:
            'La ruta de exportación priorizada del MVP es mango Edward fresco hacia Estados Unidos. Otros perfiles pueden guardarse, pero su orientación es parcial. Las guías de certificación son una función distinta y deben revisarse según tu alcance.',
    },
];

const enlaceSeccion =
    'inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-semibold text-slate-600 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700';

export default function Welcome() {
    const { auth } = usePage().props;
    const tieneCuenta = Boolean(auth?.user);
    const destinoPrincipal = tieneCuenta ? dashboard() : register();
    const accionPrincipal = tieneCuenta ? 'Ir a mi panel' : 'Crear mi cuenta';

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900 selection:bg-emerald-100 selection:text-emerald-950">
            <Head title="AgroRuta | Organiza tu predio y prepara tus certificaciones">
                <meta
                    name="description"
                    content="Organiza requisitos, documentos privados y guías de certificación agrícola con AgroRuta. Recibe orientación del equipo y prepara tu expediente paso a paso."
                />
            </Head>
            <a
                href="#contenido"
                className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3 focus:text-emerald-800"
            >
                Saltar al contenido
            </a>

            <header className="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur-sm">
                <div className="mx-auto flex min-h-20 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                    <Link
                        href={home()}
                        aria-label="AgroRuta, inicio"
                        className="flex shrink-0 items-center gap-2 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-700"
                    >
                        <span className="flex size-10 items-center justify-center rounded-xl bg-emerald-700 text-white">
                            <Sprout className="size-6" aria-hidden="true" />
                        </span>
                        <span>
                            <span className="block text-lg font-black tracking-tight">
                                AgroRuta
                            </span>
                            <span className="hidden text-xs text-slate-500 sm:block">
                                Tu expediente agrícola
                            </span>
                        </span>
                    </Link>
                    <nav
                        aria-label="Secciones de la portada"
                        className="hidden items-center gap-3 lg:flex"
                    >
                        <a href="#servicios" className={enlaceSeccion}>
                            Qué ofrecemos
                        </a>
                        <a href="#certificaciones" className={enlaceSeccion}>
                            Certificaciones
                        </a>
                        <a href="#como-funciona" className={enlaceSeccion}>
                            Cómo funciona
                        </a>
                    </nav>
                    <Button asChild variant="outline" className="shrink-0">
                        <Link href={tieneCuenta ? dashboard() : login()}>
                            {tieneCuenta ? 'Mi panel' : 'Iniciar sesión'}
                            <ArrowRight className="size-4" aria-hidden="true" />
                        </Link>
                    </Button>
                </div>
            </header>

            <main id="contenido">
                <section
                    className="mx-auto grid max-w-6xl items-center gap-10 px-4 py-12 sm:px-6 sm:py-20 lg:grid-cols-[1.15fr_1fr] lg:gap-14"
                    aria-labelledby="titulo-portada"
                >
                    <div>
                        <p className="mb-5 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800">
                            <Sprout className="size-4" aria-hidden="true" />
                            Para agricultores del Alto Piura
                        </p>
                        <h1
                            id="titulo-portada"
                            className="max-w-xl text-4xl leading-tight font-black tracking-tight text-balance sm:text-5xl"
                        >
                            Tu expediente agrícola,
                            <span className="block text-emerald-700">
                                paso a paso.
                            </span>
                        </h1>
                        <p className="mt-5 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                            Organiza tu predio, entiende los requisitos y reúne
                            los documentos para preparar tu exportación y tus
                            certificaciones. Si tienes dudas, pide orientación
                            desde tu cuenta.
                        </p>
                        <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                            <Button asChild size="lg">
                                <Link href={destinoPrincipal}>
                                    {accionPrincipal}
                                    <ArrowRight
                                        className="size-5"
                                        aria-hidden="true"
                                    />
                                </Link>
                            </Button>
                            <Button asChild size="lg" variant="outline">
                                <a href="#certificaciones">
                                    Conocer las certificaciones
                                </a>
                            </Button>
                        </div>
                        <p className="mt-5 flex items-start gap-2 text-sm leading-relaxed text-slate-600">
                            <LockKeyhole
                                className="mt-0.5 size-4 shrink-0 text-emerald-700"
                                aria-hidden="true"
                            />
                            Tu cuenta y tus documentos son personales.
                        </p>
                    </div>
                    <div className="rounded-3xl border border-emerald-200 bg-white p-5 shadow-sm sm:p-7">
                        <div className="flex items-center justify-between gap-3 border-b border-slate-200 pb-5">
                            <div>
                                <p className="text-xs font-bold tracking-wider text-emerald-700 uppercase">
                                    Así te acompaña AgroRuta
                                </p>
                                <h2 className="mt-1 text-xl font-bold">
                                    Del predio al expediente
                                </h2>
                            </div>
                            <FolderOpen
                                className="size-8 shrink-0 text-emerald-700"
                                aria-hidden="true"
                            />
                        </div>
                        <ol className="mt-5 space-y-3">
                            {(
                                [
                                    [
                                        'Tu predio',
                                        'Cultivo, variedad y mercado de destino',
                                        Tractor,
                                    ],
                                    [
                                        'Tu ruta',
                                        'Pasos disponibles y fuentes de consulta',
                                        Map,
                                    ],
                                    [
                                        'Tu evidencia',
                                        'Archivos privados y avance documental',
                                        FileCheck2,
                                    ],
                                    [
                                        'Tu apoyo',
                                        'Una consulta con seguimiento del asesor',
                                        LifeBuoy,
                                    ],
                                ] as const
                            ).map(([titulo, texto, Icon]) => {
                                return (
                                    <li
                                        key={titulo}
                                        className="flex items-start gap-3 rounded-xl bg-slate-50 p-4"
                                    >
                                        <span className="flex size-10 shrink-0 items-center justify-center rounded-lg border border-emerald-200 bg-white text-emerald-700">
                                            <Icon
                                                className="size-5"
                                                aria-hidden="true"
                                            />
                                        </span>
                                        <div>
                                            <p className="font-bold">
                                                {titulo}
                                            </p>
                                            <p className="mt-1 text-sm leading-relaxed text-slate-600">
                                                {texto}
                                            </p>
                                        </div>
                                    </li>
                                );
                            })}
                        </ol>
                        <p className="mt-5 border-t border-slate-200 pt-4 text-sm leading-relaxed text-slate-600">
                            Preparas y organizas tu documentación. La evaluación
                            y la certificación se realizan con la entidad
                            competente.
                        </p>
                    </div>
                </section>

                <section
                    id="servicios"
                    aria-labelledby="titulo-servicios"
                    className="scroll-mt-24 border-y border-slate-200 bg-white"
                >
                    <div className="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
                        <p className="text-sm font-bold text-emerald-700">
                            Qué ofrecemos
                        </p>
                        <h2
                            id="titulo-servicios"
                            className="mt-2 text-3xl font-black tracking-tight text-balance"
                        >
                            Menos documentos dispersos. Más claridad.
                        </h2>
                        <p className="mt-3 max-w-2xl text-base leading-relaxed text-slate-600">
                            Herramientas para preparar tu siguiente paso y
                            conservar la evidencia de lo que ya organizaste.
                        </p>
                        <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {servicios.map(
                                ({ icono: Icono, titulo, texto }) => (
                                    <article
                                        key={titulo}
                                        className="rounded-2xl border border-slate-200 bg-slate-50 p-5"
                                    >
                                        <span className="flex size-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800">
                                            <Icono
                                                className="size-6"
                                                aria-hidden="true"
                                            />
                                        </span>
                                        <h3 className="mt-5 text-lg font-bold">
                                            {titulo}
                                        </h3>
                                        <p className="mt-3 text-sm leading-relaxed text-slate-600">
                                            {texto}
                                        </p>
                                    </article>
                                ),
                            )}
                        </div>
                        <div className="mt-7 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-5">
                            <Map
                                className="mt-0.5 size-5 shrink-0 text-amber-800"
                                aria-hidden="true"
                            />
                            <div>
                                <h3 className="font-bold text-amber-950">
                                    La ruta priorizada de exportación del MVP
                                </h3>
                                <p className="mt-1 text-sm leading-relaxed text-amber-950">
                                    Mango Edward fresco hacia Estados Unidos.
                                    Puedes guardar otros perfiles, pero su
                                    orientación es parcial. Las guías de
                                    certificación que ves a continuación son una
                                    función distinta.
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <section
                    id="certificaciones"
                    aria-labelledby="titulo-certificaciones"
                    className="mx-auto max-w-6xl scroll-mt-24 px-4 py-12 sm:px-6 sm:py-16"
                >
                    <p className="text-sm font-bold text-emerald-700">
                        Guías de preparación disponibles
                    </p>
                    <h2
                        id="titulo-certificaciones"
                        className="mt-2 max-w-3xl text-3xl font-black tracking-tight text-balance"
                    >
                        Cada certificación tiene un propósito. Conoce el tuyo.
                    </h2>
                    <p className="mt-3 max-w-3xl text-base leading-relaxed text-slate-600">
                        No necesitas todas. Elige según tu producto, comprador y
                        mercado, y confirma tu elegibilidad con la entidad
                        correspondiente. AgroRuta te ayuda a reunir la evidencia
                        para esa preparación.
                    </p>
                    <div className="mt-8 grid items-stretch gap-5 md:grid-cols-2">
                        {certificaciones.map(
                            ({
                                nombre,
                                categoria,
                                icono: Icono,
                                finalidad,
                                ayuda,
                                nota,
                                fuente,
                            }) => (
                                <article
                                    key={nombre}
                                    className="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6"
                                >
                                    <div className="flex items-start gap-3">
                                        <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                            <Icono
                                                className="size-6"
                                                aria-hidden="true"
                                            />
                                        </span>
                                        <div>
                                            <p className="text-xs font-semibold text-slate-500">
                                                {categoria}
                                            </p>
                                            <h3 className="mt-1 text-xl font-bold">
                                                {nombre}
                                            </h3>
                                        </div>
                                    </div>
                                    <dl className="mt-5 space-y-5">
                                        <div>
                                            <dt className="text-sm font-bold text-slate-900">
                                                Para qué sirve
                                            </dt>
                                            <dd className="mt-2 text-sm leading-relaxed text-slate-600">
                                                {finalidad}
                                            </dd>
                                        </div>
                                        <div className="rounded-xl border border-emerald-100 bg-emerald-50 p-4">
                                            <dt className="flex items-center gap-2 text-sm font-bold text-emerald-900">
                                                <Check
                                                    className="size-4 shrink-0"
                                                    aria-hidden="true"
                                                />
                                                Cómo te ayuda AgroRuta
                                            </dt>
                                            <dd className="mt-2 text-sm leading-relaxed text-emerald-950">
                                                {ayuda}
                                            </dd>
                                        </div>
                                    </dl>
                                    <p className="mt-5 text-sm leading-relaxed text-slate-600">
                                        {nota}
                                    </p>
                                    <a
                                        href={fuente}
                                        target="_blank"
                                        rel="noreferrer"
                                        aria-label={`Consultar fuente oficial de ${nombre}, abre otra pestaña`}
                                        className="mt-auto inline-flex min-h-11 items-center gap-2 self-start rounded-lg pt-5 text-sm font-bold text-emerald-800 underline underline-offset-4 hover:text-emerald-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"
                                    >
                                        Consultar fuente oficial
                                        <ArrowRight
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                    </a>
                                </article>
                            ),
                        )}
                        <article className="flex flex-col justify-center rounded-2xl border border-emerald-200 bg-emerald-900 p-6 text-white sm:p-8">
                            <BadgeCheck
                                className="size-9 text-emerald-200"
                                aria-hidden="true"
                            />
                            <h3 className="mt-5 text-2xl font-bold text-balance">
                                Tu avance mide preparación, no aprobación.
                            </h3>
                            <p className="mt-4 text-base leading-relaxed text-emerald-50">
                                Guardar archivos y completar pasos te permite
                                ordenar el expediente. Los certificados y sellos
                                los emite SENASA o la entidad certificadora
                                competente, después de su evaluación.
                            </p>
                            <p className="mt-5 border-t border-emerald-700 pt-5 text-sm leading-relaxed text-emerald-100">
                                AgroRuta no garantiza una certificación, una
                                venta ni la autorización para exportar.
                            </p>
                        </article>
                    </div>
                </section>

                <section
                    id="como-funciona"
                    aria-labelledby="titulo-pasos"
                    className="scroll-mt-24 border-y border-slate-200 bg-white"
                >
                    <div className="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
                        <p className="text-sm font-bold text-emerald-700">
                            Cómo funciona
                        </p>
                        <h2
                            id="titulo-pasos"
                            className="mt-2 text-3xl font-black tracking-tight"
                        >
                            Empieza por tu predio. Avanza a tu ritmo.
                        </h2>
                        <ol className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                            {pasos.map(({ titulo, texto }, i) => (
                                <li
                                    key={titulo}
                                    className="border-t-2 border-emerald-200 pt-5"
                                >
                                    <span
                                        className="flex size-10 items-center justify-center rounded-full bg-emerald-700 font-bold text-white"
                                        aria-label={`Paso ${i + 1}`}
                                    >
                                        {i + 1}
                                    </span>
                                    <h3 className="mt-4 text-lg font-bold">
                                        {titulo}
                                    </h3>
                                    <p className="mt-2 text-sm leading-relaxed text-slate-600">
                                        {texto}
                                    </p>
                                </li>
                            ))}
                        </ol>
                    </div>
                </section>

                <section
                    aria-labelledby="titulo-preguntas"
                    className="mx-auto max-w-3xl px-4 py-12 sm:px-6 sm:py-16"
                >
                    <p className="text-sm font-bold text-emerald-700">
                        Antes de empezar
                    </p>
                    <h2
                        id="titulo-preguntas"
                        className="mt-2 text-3xl font-black tracking-tight"
                    >
                        Resolvamos lo más importante.
                    </h2>
                    <div className="mt-7 space-y-3">
                        {preguntas.map(({ pregunta, respuesta }) => (
                            <details
                                key={pregunta}
                                className="rounded-xl border border-slate-200 bg-white p-5"
                            >
                                <summary className="min-h-11 cursor-pointer content-center rounded-lg font-bold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-700">
                                    {pregunta}
                                </summary>
                                <p className="mt-3 text-sm leading-relaxed text-slate-600">
                                    {respuesta}
                                </p>
                            </details>
                        ))}
                    </div>
                </section>

                <section
                    aria-labelledby="titulo-empezar"
                    className="border-t border-emerald-200 bg-emerald-50"
                >
                    <div className="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 px-4 py-10 sm:px-6 sm:py-12 md:flex-row md:items-center">
                        <div>
                            <h2
                                id="titulo-empezar"
                                className="text-2xl font-black tracking-tight"
                            >
                                Tu siguiente paso puede quedar más claro.
                            </h2>
                            <p className="mt-2 max-w-2xl text-base leading-relaxed text-slate-600">
                                Empieza a organizar tus documentos y consulta al
                                equipo cuando necesites orientación.
                            </p>
                        </div>
                        <Button
                            asChild
                            size="lg"
                            className="w-full shrink-0 md:w-auto"
                        >
                            <Link href={destinoPrincipal}>
                                {accionPrincipal}
                                <ArrowRight
                                    className="size-5"
                                    aria-hidden="true"
                                />
                            </Link>
                        </Button>
                    </div>
                </section>
            </main>

            <footer className="border-t border-slate-200 bg-white">
                <div className="mx-auto flex max-w-6xl flex-col justify-between gap-4 px-4 py-7 text-sm sm:px-6 md:flex-row">
                    <div>
                        <p className="font-bold text-slate-900">
                            AgroRuta · Alto Piura, Perú
                        </p>
                        <p className="mt-1 max-w-xl leading-relaxed text-slate-600">
                            Orientación y preparación documental para
                            agricultores individuales.
                        </p>
                    </div>
                    <a href="#certificaciones" className={enlaceSeccion}>
                        Ver guías y fuentes oficiales
                    </a>
                    <Link href="/privacidad" className={enlaceSeccion}>
                        Privacidad y tratamiento de datos
                    </Link>
                </div>
            </footer>
        </div>
    );
}
