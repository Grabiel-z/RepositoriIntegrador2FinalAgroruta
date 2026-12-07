import { Link, usePage } from '@inertiajs/react';
import { MessageCircle, FolderArchive, House, Map, Menu } from 'lucide-react';
import { useRouteContext } from '@/hooks/use-route-context';
import { useSidebar } from '@/components/ui/sidebar';

export function BottomNav() {
    const { url, props } = usePage();
    const contexto = useRouteContext();
    const { toggleSidebar } = useSidebar();
    if (props.auth.user.rol !== 'agricultor') {
        return null;
    }
    const items = [
        {
            name: 'Inicio',
            href: contexto.inicio,
            icon: House,
            active: url.startsWith('/dashboard'),
        },
        {
            name: 'Mis rutas',
            href: '/mis-rutas',
            icon: Map,
            active: [
                '/mis-rutas',
                '/roadmap',
                '/requisitos',
                '/certificaciones',
                '/predio',
            ].some((p) => url.startsWith(p)),
        },
        {
            name: 'Archivos',
            href: contexto.archivos,
            icon: FolderArchive,
            active: url.startsWith('/mis-archivos'),
        },
        {
            name: 'Soporte',
            href: '/ayuda/solicitudes',
            icon: MessageCircle,
            active: url.startsWith('/ayuda'),
        },
    ];

    return (
        <nav className="fixed right-0 bottom-0 left-0 z-50 flex items-center justify-around border-t border-slate-200 bg-white px-1.5 py-1.5 shadow-md lg:hidden">
            {items.map((item) => {
                const Icon = item.icon;

                return (
                    <Link
                        key={item.name}
                        href={item.href}
                        className={`flex min-h-[48px] min-w-12 flex-1 flex-col items-center justify-center gap-1 rounded-xl border px-1 py-1 text-[11px] font-bold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 ${
                            item.active
                                ? 'border-emerald-700 bg-emerald-700 text-white shadow-xs'
                                : 'border-transparent text-slate-600 hover:border-slate-200 hover:bg-slate-50 hover:text-slate-900'
                        }`}
                    >
                        <Icon
                            className={`h-5 w-5 shrink-0 ${item.active ? 'stroke-[2.4]' : 'stroke-[2]'}`}
                        />
                        <span className="truncate">{item.name}</span>
                    </Link>
                );
            })}
            <button
                onClick={toggleSidebar}
                className="flex min-h-[48px] flex-1 flex-col items-center justify-center gap-1 rounded-xl px-1 text-[11px] font-bold text-slate-600 focus-visible:outline-2 focus-visible:outline-emerald-700"
                aria-label="Abrir más opciones"
            >
                <Menu className="h-5 w-5" />
                <span>Más</span>
            </button>
        </nav>
    );
}
