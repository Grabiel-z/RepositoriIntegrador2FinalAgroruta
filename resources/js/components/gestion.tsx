import { Head, Link, usePage } from '@inertiajs/react';
import {
    Children,
    cloneElement,
    isValidElement,
    useId,
    type ReactNode,
} from 'react';
export { useConfirmation } from '@/hooks/use-confirmation';
import {
    show as agricultorShow,
    index as agricultorIndex,
} from '@/routes/ayuda/solicitudes';
import {
    show as asesorShow,
    index as asesorIndex,
} from '@/routes/soporte/casos';
import {
    show as adminShow,
    index as adminIndex,
} from '@/routes/administracion/casos';
import type {
    EstadoCaso,
    Pagina,
    PrioridadCaso,
    Rol,
} from '@/types/soporte';

export const inputClass =
    'min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-base text-slate-900 focus-visible:outline-2 focus-visible:outline-emerald-700';
export const buttonClass =
    'inline-flex min-h-11 items-center justify-center rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white hover:bg-emerald-800 disabled:cursor-wait disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700';
export const secondaryClass =
    'inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-slate-800 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-emerald-700';
export function Workspace({
    title,
    description,
    children,
    actions,
}: {
    title: string;
    description?: string;
    children: ReactNode;
    actions?: ReactNode;
}) {
    const { errors } = usePage<{
        success?: string;
        errors: Record<string, string>;
    }>().props;
    return (
        <>
            <Head title={`${title} | AgroRuta`} />
            <main className="min-h-screen space-y-6 bg-slate-50 px-4 py-6 pb-28 text-slate-900 sm:px-8">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p className="text-sm font-semibold text-emerald-700">
                            AgroRuta
                        </p>
                        <h1 className="text-3xl font-bold">{title}</h1>
                        {description && (
                            <p className="mt-2 max-w-3xl text-slate-600">
                                {description}
                            </p>
                        )}
                    </div>
                    {actions}
                </header>
                {Object.keys(errors).length > 0 && (
                    <div
                        role="alert"
                        className="rounded-lg border border-red-200 bg-red-50 p-4"
                    >
                        <p className="font-semibold">Revisa estos datos:</p>
                        <ul className="list-inside list-disc">
                            {Object.entries(errors).map(([key, value]) => (
                                <li key={key}>{value}</li>
                            ))}
                        </ul>
                    </div>
                )}
                {children}
            </main>
        </>
    );
}
export function Section({
    title,
    children,
}: {
    title?: string;
    children: ReactNode;
}) {
    return (
        <section className="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            {title && <h2 className="text-xl font-bold">{title}</h2>}
            {children}
        </section>
    );
}
export function Field({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) {
    const id = useId();
    const control = Children.toArray(children).find(
        (child) =>
            isValidElement<{ id?: string }>(child) &&
            typeof child.type === 'string' &&
            ['input', 'select', 'textarea'].includes(child.type),
    );
    const controlId = isValidElement<{ id?: string }>(control)
        ? (control.props.id ?? id)
        : id;
    return (
        <div className="grid gap-1.5 text-sm font-semibold text-slate-700">
            <label htmlFor={controlId}>{label}</label>
            {Children.map(children, (child) =>
                isValidElement<{ id?: string }>(child) &&
                typeof child.type === 'string' &&
                ['input', 'select', 'textarea'].includes(child.type)
                    ? cloneElement(child, { id: controlId })
                    : child,
            )}
        </div>
    );
}
export function Estado({ estado }: { estado: EstadoCaso }) {
    const labels = {
        abierto: 'Abierto',
        en_atencion: 'En atención',
        esperando_agricultor: 'Esperando al agricultor',
        resuelto: 'Solución propuesta',
        cerrado: 'Cerrado',
    };
    return (
        <span className="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-sm font-semibold text-emerald-800">
            {labels[estado]}
        </span>
    );
}
export function Prioridad({ prioridad = 'media' }: { prioridad?: PrioridadCaso }) {
    const styles: Record<PrioridadCaso, { label: string; className: string }> =
        {
            baja: {
                label: 'Prioridad baja',
                className: 'bg-slate-100 text-slate-700',
            },
            media: {
                label: 'Prioridad media',
                className: 'bg-sky-50 text-sky-800',
            },
            alta: {
                label: 'Prioridad alta',
                className: 'bg-amber-100 text-amber-900',
            },
            critica: {
                label: 'Prioridad crítica',
                className: 'bg-red-100 text-red-800',
            },
        };
    const item = styles[prioridad] ?? styles.media;
    return (
        <span
            className={`inline-flex rounded-full px-3 py-1 text-sm font-semibold ${item.className}`}
        >
            {item.label}
        </span>
    );
}
export function caseUrl(id: number, rol: Rol) {
    return rol === 'agricultor'
        ? agricultorShow.url(id)
        : rol === 'asesor'
          ? asesorShow.url(id)
          : adminShow.url(id);
}
export function casesUrl(rol: Rol) {
    return rol === 'agricultor'
        ? agricultorIndex.url()
        : rol === 'asesor'
          ? asesorIndex.url()
          : adminIndex.url();
}
export function Pagination({ pagina }: { pagina: Pagina<unknown> }) {
    return (
        <nav
            aria-label="Paginación"
            className="flex flex-wrap items-center gap-2"
        >
            <p className="mr-3 text-sm text-slate-600">
                {pagina.total} resultados
            </p>
            {pagina.links.map((link, i) =>
                link.url ? (
                    <Link
                        key={i}
                        href={link.url}
                        className={link.active ? buttonClass : secondaryClass}
                    >
                        {link.label.includes('Previous')
                            ? 'Anterior'
                            : link.label.includes('Next')
                              ? 'Siguiente'
                              : link.label}
                    </Link>
                ) : null,
            )}
        </nav>
    );
}
export function fecha(value?: string | null) {
    return value
        ? new Date(value).toLocaleString('es-PE', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '—';
}
