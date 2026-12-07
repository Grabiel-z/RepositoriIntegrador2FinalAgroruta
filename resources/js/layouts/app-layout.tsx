import { createContext, useContext } from 'react';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { BreadcrumbItem } from '@/types';

const AppLayoutContext = createContext<boolean>(false);

export default function AppLayout({
    breadcrumbs = [],
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
}) {
    const isAlreadyInside = useContext(AppLayoutContext);

    // Evita duplicar el layout, header o sidebar si ya está envuelto en AppLayout
    if (isAlreadyInside) {
        return <>{children}</>;
    }

    return (
        <AppLayoutContext.Provider value={true}>
            <AppLayoutTemplate breadcrumbs={breadcrumbs}>
                {children}
            </AppLayoutTemplate>
        </AppLayoutContext.Provider>
    );
}
