import { cerrarSesionConLimpieza } from '@/lib/cola-evidencias';
import { Link, usePage } from '@inertiajs/react';
import {
    BadgeCheck,
    CircleHelp,
    FolderArchive,
    House,
    LogOut,
    Map,
    Tractor,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useRouteContext } from '@/hooks/use-route-context';
import { useInitials } from '@/hooks/use-initials';
import { logout, orientacion } from '@/routes';
import type { NavItem } from '@/types';
import { index as adminIndex, actividad } from '@/routes/administracion';
import { index as usuariosIndex } from '@/routes/administracion/usuarios';
import { index as adminCasosIndex } from '@/routes/administracion/casos';
import { index as catalogoIndex } from '@/routes/administracion/catalogo';
import { index as fuentesIndex } from '@/routes/administracion/fuentes';
import { index as soporteIndex } from '@/routes/soporte';
import { index as soporteCasosIndex } from '@/routes/soporte/casos';
import { index as notificacionesIndex } from '@/routes/notificaciones';
import { edit as perfilEdit } from '@/routes/profile';

const mainNavItems: NavItem[] = [
    { title: 'Inicio', href: '/dashboard', icon: House },
    { title: 'Mis rutas', href: '/mis-rutas', icon: Map },
    { title: 'Archivos', href: '/mis-archivos', icon: FolderArchive },
    { title: 'Soporte', href: '/ayuda/solicitudes', icon: CircleHelp },
];

function SidebarUserSection() {
    const { auth } = usePage().props;
    const user = auth.user;
    const getInitials = useInitials();

    if (!user) {
        return null;
    }

    return (
        <div className="space-y-2 rounded-xl border border-slate-200/90 bg-white p-2.5 text-slate-900 shadow-2xs">
            <div className="flex items-center gap-2.5 px-1 py-0.5">
                <Avatar className="h-10 w-10 shrink-0 rounded-xl border border-emerald-100 bg-emerald-50">
                    <AvatarImage src={user.avatar} alt={user.name} />
                    <AvatarFallback className="bg-emerald-50 text-xs font-bold text-emerald-800">
                        {getInitials(user.name)}
                    </AvatarFallback>
                </Avatar>
                <div className="min-w-0 flex-1">
                    <span className="block truncate text-sm font-bold text-slate-900">
                        {user.name}
                    </span>
                    <Link
                        href={perfilEdit()}
                        className="mt-0.5 inline-flex min-h-7 items-center rounded-md text-xs font-semibold text-emerald-800 underline-offset-2 hover:text-emerald-950 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                    >
                        Mi cuenta
                    </Link>
                </div>
            </div>
            <Link
                href={logout()}
                onClick={(event) => {
                    event.preventDefault();
                    void cerrarSesionConLimpieza();
                }}
                as="button"
                className="flex min-h-9 w-full items-center justify-start gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold text-slate-500 transition-colors hover:bg-red-50 hover:text-red-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
            >
                <LogOut className="h-3.5 w-3.5 shrink-0" />
                Cerrar sesión
            </Link>
        </div>
    );
}

export function AppSidebar() {
    const { auth, avisosSinLeer, seguimientoEnabled, monitoringEnabled } =
        usePage().props;
    const contexto = useRouteContext();
    const navegacionAgricultor = mainNavItems.map((i) => ({
        ...i,
        href:
            i.href === '/dashboard'
                ? contexto.inicio
                : i.href === '/mis-archivos'
                  ? contexto.archivos
                  : i.href,
    }));
    const rol = auth.user.rol;
    const items: NavItem[] =
        rol === 'administrador'
            ? [
                  { title: 'Administración', href: adminIndex(), icon: House },
                  { title: 'Usuarios', href: usuariosIndex(), icon: Tractor },
                  {
                      title: 'Atención',
                      href: adminCasosIndex(),
                      icon: CircleHelp,
                  },
                  { title: 'Catálogo', href: catalogoIndex(), icon: Map },
                  { title: 'Fuentes', href: fuentesIndex(), icon: BadgeCheck },
                  {
                      title: 'Solicitudes de privacidad',
                      href: '/administracion/privacidad',
                      icon: FolderArchive,
                  },
                  {
                      title: 'Actividad',
                      href: actividad(),
                      icon: FolderArchive,
                  },
                  {
                      title: 'Ayuda de uso',
                      href: orientacion(),
                      icon: CircleHelp,
                  },
              ]
            : rol === 'asesor'
              ? [
                    { title: 'Mi atención', href: soporteIndex(), icon: House },
                    {
                        title: 'Mis casos',
                        href: soporteCasosIndex(),
                        icon: CircleHelp,
                    },
                    {
                        title: 'Ayuda de uso',
                        href: orientacion(),
                        icon: CircleHelp,
                    },
                ]
              : mainNavItems;
    const menu = [
        ...items,
        ...(rol === 'agricultor'
            ? [
                  {
                      title: 'Predios y cultivos',
                      href: '/mis-rutas',
                      icon: Tractor,
                  },
                  { title: 'Guía de uso', href: '/ayuda', icon: CircleHelp },
              ]
            : []),
        {
            title: 'Privacidad y mis datos',
            href: '/privacidad/mis-datos',
            icon: BadgeCheck,
        },
        ...(rol === 'administrador' && monitoringEnabled
            ? [
                  {
                      title: 'Monitoreo y pruebas',
                      href: '/administracion/monitoreo',
                      icon: BadgeCheck,
                  },
              ]
            : []),
        {
            title: 'Avances y reportes',
            href: '/indicadores',
            icon: FolderArchive,
        },
        ...(rol === 'agricultor'
            ? [
                  {
                      title: 'Organizaciones',
                      href: '/organizaciones',
                      icon: Tractor,
                  },
              ]
            : []),
        {
            title: `Notificaciones (${Number(avisosSinLeer ?? 0)})`,
            href: notificacionesIndex(),
            icon: CircleHelp,
        },
    ];
    return (
        <Sidebar
            collapsible="icon"
            variant="inset"
            className="border-r border-slate-200 bg-slate-50 shadow-xs"
        >
            <SidebarHeader className="border-b border-slate-200 bg-white p-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600"
                        >
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent className="agroruta-sidebar-scroll bg-slate-50 py-3">
                {rol === 'agricultor' ? (
                    <>
                        <NavMain items={navegacionAgricultor} />
                        <details className="mx-3 mt-3 rounded-lg border border-slate-200 bg-white">
                            <summary className="min-h-11 cursor-pointer px-3 py-3 text-sm font-semibold text-slate-600">
                                Más opciones
                            </summary>
                            <NavMain
                                items={menu
                                    .slice(mainNavItems.length)
                                    .filter(
                                        (i) =>
                                            seguimientoEnabled !== false ||
                                            ![
                                                '/indicadores',
                                                '/organizaciones',
                                            ].includes(String(i.href)),
                                    )}
                            />
                        </details>
                    </>
                ) : (
                    <NavMain
                        items={
                            seguimientoEnabled === false
                                ? menu.filter(
                                      (i) =>
                                          i.href !== '/indicadores' &&
                                          i.href !== '/organizaciones',
                                  )
                                : menu
                        }
                    />
                )}
            </SidebarContent>
            <SidebarFooter className="border-t border-slate-200 bg-slate-50 p-3">
                <SidebarUserSection />
            </SidebarFooter>
        </Sidebar>
    );
}
