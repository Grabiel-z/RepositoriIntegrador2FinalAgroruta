export function abrir(): Promise<IDBDatabase> {
    return new Promise((resolve, reject) => {
        const solicitud = indexedDB.open('agroruta-evidencias', 1);
        solicitud.onupgradeneeded = () =>
            solicitud.result.createObjectStore('colas');
        solicitud.onsuccess = () => resolve(solicitud.result);
        solicitud.onerror = () => reject(solicitud.error);
    });
}

export async function leerCola<T>(clave: string): Promise<T | undefined> {
    const db = await abrir();
    try {
        return await new Promise((resolve, reject) => {
            const t = db.transaction('colas', 'readwrite');
            const store = t.objectStore('colas');
            const r = store.get(clave);
            let datos: T | undefined;
            r.onsuccess = () => {
                const registro = r.result as { formato?: number; vence?: number; datos?: T } | undefined;
                if (registro?.formato === 2 && typeof registro.vence === 'number' && registro.vence > Date.now()) datos = registro.datos;
                else store.delete(clave); // También elimina colas antiguas sin caducidad.
            };
            t.oncomplete = () => resolve(datos);
            t.onabort = () => reject(t.error);
            r.onerror = () => reject(r.error);
        });
    } finally {
        db.close();
    }
}

export async function guardarCola(
    clave: string,
    datos: unknown,
): Promise<void> {
    const db = await abrir();
    try {
        await new Promise<void>((resolve, reject) => {
            const t = db.transaction('colas', 'readwrite');
            if (datos === undefined) t.objectStore('colas').delete(clave);
            else t.objectStore('colas').put({ formato: 2, vence: Date.now() + 24 * 3600000, datos }, clave);
            t.oncomplete = () => resolve();
            t.onerror = () => reject(t.error);
            t.onabort = () => reject(t.error);
        });
    } finally {
        db.close();
    }
}
