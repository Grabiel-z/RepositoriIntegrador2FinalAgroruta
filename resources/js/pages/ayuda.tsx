import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    BadgeCheck,
    CircleHelp,
    FileText,
    Map,
    ShieldCheck,
    Sun,
    Tractor,
} from 'lucide-react';
import {
    create as solicitarAyuda,
    index as misSolicitudes,
} from '@/routes/ayuda/solicitudes';
import { buttonClass, secondaryClass } from '@/components/gestion';

const quickLinks = [
    {
        title: 'Actualizar mi predio',
        description:
            'Corrige cultivo, variedad, ubicación o hectáreas de tu unidad productiva.',
        href: '/predio/crear',
        icon: Tractor,
    },
    {
        title: 'Continuar mi roadmap',
        description:
            'Revisa el siguiente paso fitosanitario que debes completar para exportar.',
        href: '/roadmap',
        icon: Map,
    },
    {
        title: 'Gestionar certificaciones',
        description:
            'Organiza carpetas y evidencias para BPA, orgánico y otros sellos de calidad.',
        href: '/certificaciones',
        icon: BadgeCheck,
    },
];

export default function Ayuda() {
    return (
        <>
            <Head title="Ayuda y Orientación | AgroRuta" />
            <main className="min-h-screen bg-slate-50 px-4 py-6 pb-28 text-slate-900 sm:px-8 sm:py-8">
                <div className="mx-auto max-w-4xl space-y-6">
                    {/* Encabezado */}
                    <header>
                        <p className="text-xs font-bold tracking-wider text-emerald-700 uppercase">
                            Centro de orientación
                        </p>
                        <h1 className="mt-1 text-3xl font-black tracking-tight text-slate-900 sm:text-4xl">
                            Orientación clara para trabajo en campo
                        </h1>
                        <p className="mt-2 max-w-2xl text-sm leading-relaxed font-medium text-slate-600">
                            Usa estas opciones para retomar tu avance
                            fitosanitario, actualizar los datos técnicos de tu
                            predio u organizar los documentos de certificación.
                        </p>
                    </header>

                    {/* Tarjeta destacada: ¿Por dónde continuar? */}
                    <section className="rounded-2xl border border-amber-200 bg-amber-50/60 p-5 shadow-xs sm:p-7">
                        <div className="flex flex-col gap-5 sm:flex-row sm:items-center">
                            <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                                <CircleHelp className="h-8 w-8" />
                            </span>
                            <div className="flex-1">
                                <h2 className="text-xl font-black text-slate-900">
                                    ¿No sabes por dónde continuar?
                                </h2>
                                <p className="mt-1 text-sm leading-relaxed font-medium text-slate-600">
                                    En tu Inicio se muestra una única tarea
                                    prioritaria del día. Completa sus requisitos
                                    y vuelve al roadmap para ver el avance total
                                    de las 5 etapas.
                                </p>
                            </div>
                            <Link
                                href="/dashboard"
                                className="inline-flex min-h-12 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-amber-600 px-6 text-sm font-bold text-white shadow-xs transition-colors hover:bg-amber-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600"
                            >
                                Ir a Inicio <ArrowRight className="h-4 w-4" />
                            </Link>
                        </div>
                    </section>

                    {/* Accesos rápidos */}
                    <section className="space-y-4 rounded-2xl border border-emerald-200 bg-white p-5">
                        <h2 className="text-xl font-bold">
                            Ayuda del equipo AgroRuta
                        </h2>
                        <p>
                            Envía una consulta, elige qué documentos compartir y
                            sigue las respuestas de un asesor.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Link
                                className={buttonClass}
                                href={solicitarAyuda()}
                            >
                                Solicitar ayuda
                            </Link>
                            <Link
                                className={secondaryClass}
                                href={misSolicitudes()}
                            >
                                Mis solicitudes
                            </Link>
                        </div>
                    </section>
                    <section className="space-y-3">
                        <h2 className="text-xl font-black text-slate-900">
                            Accesos rápidos
                        </h2>
                        <div className="grid gap-4 sm:grid-cols-3">
                            {quickLinks.map(
                                ({ title, description, href, icon: Icon }) => (
                                    <Link
                                        key={title}
                                        href={href}
                                        className="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition-all hover:border-emerald-300 hover:shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                                    >
                                        <div>
                                            <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 transition-colors group-hover:bg-emerald-100">
                                                <Icon className="h-6 w-6" />
                                            </div>
                                            <h3 className="mt-4 text-base font-bold text-slate-900">
                                                {title}
                                            </h3>
                                            <p className="mt-1.5 text-xs leading-relaxed font-medium text-slate-600">
                                                {description}
                                            </p>
                                        </div>
                                        <span className="mt-5 inline-flex items-center gap-1.5 text-xs font-bold tracking-wider text-emerald-700 uppercase group-hover:text-emerald-800">
                                            Abrir{' '}
                                            <ArrowRight className="h-3.5 w-3.5 transition-transform group-hover:translate-x-1" />
                                        </span>
                                    </Link>
                                ),
                            )}
                        </div>
                    </section>

                    {/* Consejos solares y certificación */}
                    <section className="grid gap-4 sm:grid-cols-2">
                        <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
                            <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700 shadow-xs">
                                <Sun className="h-6 w-6" />
                            </div>
                            <h2 className="mt-4 text-base font-bold text-slate-900">
                                Lectura bajo luz solar intensa
                            </h2>
                            <p className="mt-1.5 text-xs leading-relaxed font-medium text-slate-600">
                                AgroRuta utiliza contrastes óptimos de alta
                                visibilidad, bordes definidos y tipografías con
                                peso legible para reducir el deslumbramiento en
                                campo. Si necesitas mayor claridad, incrementa
                                el brillo de tu dispositivo al revisar
                                expedientes.
                            </p>
                        </div>

                        <div className="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
                            <div>
                                <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                                    <ShieldCheck className="h-6 w-6" />
                                </div>
                                <h2 className="mt-4 text-base font-bold text-slate-900">
                                    Sobre certificaciones y trámites
                                </h2>
                                <p className="mt-1.5 text-xs leading-relaxed font-medium text-slate-600">
                                    La plataforma organiza y valida tus
                                    requisitos técnicos; la aprobación oficial
                                    de los códigos CLP y certificados sanitarios
                                    corresponde siempre a SENASA o a la entidad
                                    acreditada.
                                </p>
                            </div>
                            <Link
                                href="/certificaciones"
                                className="mt-5 inline-flex min-h-12 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 text-xs font-bold tracking-wider text-slate-700 uppercase shadow-xs transition-colors hover:border-slate-400 hover:bg-slate-50"
                            >
                                <FileText className="h-4 w-4" />
                                Ver certificaciones
                            </Link>
                        </div>
                    </section>
                </div>
            </main>
        </>
    );
}

Ayuda.layout = {
    breadcrumbs: [
        { title: 'Inicio', href: '/dashboard' },
        { title: 'Ayuda', href: '/ayuda' },
    ],
};
