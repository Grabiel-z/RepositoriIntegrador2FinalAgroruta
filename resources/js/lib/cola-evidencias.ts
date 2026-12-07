import { router } from '@inertiajs/react';
import { logout } from '@/routes';

import { abrir } from './almacen-evidencias';
export { leerCola, guardarCola } from './almacen-evidencias';

export async function limpiarColas(): Promise<void> {
    window.dispatchEvent(new Event('agroruta-logout'));
    const db = await abrir();
    try {
        await new Promise<void>((resolve, reject) => {
            const t = db.transaction('colas', 'readwrite');
            t.objectStore('colas').clear();
            t.oncomplete = () => resolve();
            t.onerror = () => reject(t.error);
        });
    } finally {
        db.close();
    }
}

export function csrf(): string {
    const valor = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='));
    return valor ? decodeURIComponent(valor.slice('XSRF-TOKEN='.length)) : '';
}

export async function cerrarSesionConLimpieza(): Promise<void> {
    try {
        await limpiarColas();
    } catch {
        /* Un navegador sin IndexedDB también debe permitir salir. */
    }
    router.flushAll();
    router.post(logout.url());
}
