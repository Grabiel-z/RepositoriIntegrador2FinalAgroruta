import { usePage } from '@inertiajs/react';

export function useRouteContext() {
    const { props } = usePage();
    const p = props as unknown as {
        predio?: { id: number } | null;
        certificacion?: { id: number; predio?: { id: number } | null };
        seleccion?: { predio_id?: string; ruta?: string };
        rutas?: { id: number; tipo: string; predio_id: number | null }[];
        caso?: {
            contexto?: { tipo?: string; id?: number; predio_id?: number };
        };
    };
    const contexto = p.caso?.contexto;
    const seleccionada = p.rutas?.find(
        (r) => `${r.tipo}:${r.id}` === p.seleccion?.ruta,
    );
    const predioId =
        p.predio?.id ??
        p.certificacion?.predio?.id ??
        seleccionada?.predio_id ??
        contexto?.predio_id ??
        (contexto?.tipo === 'exportacion' ? contexto.id : undefined) ??
        (p.seleccion?.predio_id ? Number(p.seleccion.predio_id) : undefined);
    const rutaId = p.certificacion
        ? `certificacion:${p.certificacion.id}`
        : (p.seleccion?.ruta ??
          (predioId ? `exportacion:${predioId}` : undefined));
    return {
        inicio: predioId ? `/dashboard?predio_id=${predioId}` : '/dashboard',
        archivos: rutaId ? `/mis-archivos?ruta=${rutaId}` : '/mis-archivos',
    };
}
