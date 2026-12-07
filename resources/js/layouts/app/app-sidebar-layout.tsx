import { usePage } from '@inertiajs/react';
import { BottomNav } from '@/components/bottom-nav';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    const { success } = usePage().props;
    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent
                variant="sidebar"
                className="flex min-h-screen min-w-0 flex-col overflow-x-clip bg-agroruta-canvas text-agroruta-ink"
            >
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {typeof success === 'string' && (
                    <p
                        role="status"
                        className="mx-4 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 lg:mx-8"
                    >
                        {success}
                    </p>
                )}
                <div className="w-full flex-1 pb-24 lg:pb-0">{children}</div>
                <BottomNav />
            </AppContent>
        </AppShell>
    );
}
