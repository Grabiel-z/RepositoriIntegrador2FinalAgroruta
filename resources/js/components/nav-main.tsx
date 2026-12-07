import { Link } from '@inertiajs/react';
import {
    useSidebar,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { NavItem } from '@/types';

export function NavMain({ items }: { items: NavItem[] }) {
    const { isCurrentUrl } = useCurrentUrl();
    const { setOpenMobile } = useSidebar();

    return (
        <SidebarGroup className="px-2 py-2">
            <SidebarGroupLabel className="px-3 py-1 text-[11px] font-black tracking-wider text-emerald-800 uppercase">
                Navegación
            </SidebarGroupLabel>
            <SidebarMenu className="mt-2 space-y-1.5">
                {items.map((item) => {
                    const active = isCurrentUrl(item.href);
                    return (
                        <SidebarMenuItem key={item.title}>
                            <SidebarMenuButton
                                asChild
                                isActive={active}
                                tooltip={{ children: item.title }}
                                className={`min-h-11 cursor-pointer rounded-xl border px-3 py-2 text-sm font-bold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 ${
                                    active
                                        ? 'border-emerald-700 bg-emerald-700 text-white shadow-xs'
                                        : 'border-transparent text-slate-700 hover:border-slate-200 hover:bg-slate-100 hover:text-slate-900'
                                }`}
                            >
                                <Link
                                    href={item.href}
                                    prefetch
                                    onClick={() => setOpenMobile(false)}
                                >
                                    {item.icon && (
                                        <item.icon
                                            className={`h-4.5 w-4.5 shrink-0 ${
                                                active
                                                    ? 'text-white'
                                                    : 'text-emerald-700'
                                            }`}
                                        />
                                    )}
                                    <span className="truncate">
                                        {item.title}
                                    </span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
