import { Link, usePage } from '@inertiajs/react';
import { Bell, Sprout } from 'lucide-react';
import { useRouteContext } from '@/hooks/use-route-context';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const contexto = useRouteContext();
    const { avisosSinLeer } = usePage().props;
    return (
        <header className="flex h-14 shrink-0 items-center justify-between border-b border-slate-200 bg-white px-4 shadow-xs lg:h-16 lg:px-6">
            <div className="flex items-center gap-3">
                <Link
                    href={contexto.inicio}
                    className="flex items-center gap-2 lg:hidden"
                >
                    <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-700 text-white shadow-xs">
                        <Sprout className="h-5 w-5" />
                    </span>
                    <span className="text-base font-black tracking-tight text-slate-900">
                        AgroRuta
                    </span>
                </Link>
                <div className="hidden items-center gap-3 lg:flex">
                    <SidebarTrigger className="h-10 w-10 cursor-pointer rounded-xl border border-slate-200 text-slate-700 transition-colors hover:bg-slate-100 hover:text-slate-900" />
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>
            </div>
            <div className="flex items-center gap-2">
                <Link
                    href="/notificaciones"
                    aria-label={`Notificaciones: ${Number(avisosSinLeer ?? 0)} sin leer`}
                    className="relative inline-flex size-11 items-center justify-center rounded-xl text-slate-600 hover:bg-slate-100"
                >
                    <Bell className="size-5" />
                    {Number(avisosSinLeer ?? 0) > 0 && (
                        <span className="absolute top-0 right-0 rounded-full bg-emerald-700 px-1.5 text-xs text-white">
                            {Number(avisosSinLeer)}
                        </span>
                    )}
                </Link>
                <SidebarTrigger
                    aria-label="Abrir menú"
                    className="h-10 w-10 rounded-xl border border-slate-200 text-slate-700 lg:hidden"
                />
            </div>
        </header>
    );
}
