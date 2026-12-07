import { Head, Link, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import type { SolicitudDerecho } from './mis-datos';

function Atender({ solicitud }: { solicitud: SolicitudDerecho }) {
    const f = useForm({ estado: 'en_revision', respuesta: '' });
    return <article className="space-y-3 rounded-lg border border-slate-200 bg-white p-5">
        <p className="font-semibold">{solicitud.tipo} · {solicitud.estado} · {new Date(solicitud.created_at).toLocaleString('es-PE')}</p><p className="break-all text-xs">{solicitud.codigo}</p><p>{solicitud.detalle}</p>
        {solicitud.respuesta && <p>{solicitud.respuesta}</p>}
        {!['respondida', 'denegada'].includes(solicitud.estado) && <form className="space-y-3" onSubmit={e => { e.preventDefault(); f.patch(`/administracion/privacidad/${solicitud.id}`); }}>
            <label className="block">Estado<select className="ml-3 rounded border p-2" value={f.data.estado} onChange={e => f.setData('estado', e.target.value)}><option value="en_revision">En revisión</option><option value="respondida">Respondida</option><option value="denegada">Denegada con motivo</option></select></label>
            <label className="block">Actuación realizada y respuesta al titular<textarea className="mt-1 block min-h-24 w-full rounded border p-3" value={f.data.respuesta} maxLength={5000} onChange={e => f.setData('respuesta', e.target.value)} /></label><InputError message={f.errors.respuesta} />
            <button disabled={f.processing} className="rounded-lg bg-emerald-800 px-4 py-3 text-white">Registrar respuesta</button>
        </form>}
    </article>;
}

export default function AdministracionPrivacidad({ solicitudes, plazos }: { solicitudes: { data: SolicitudDerecho[]; current_page: number; last_page: number }; plazos: Record<string, number> }) {
    return <main className="min-h-screen bg-slate-50 p-6 text-slate-950"><Head title="Atención de privacidad" />
        <div className="mx-auto max-w-5xl space-y-6"><Link href="/administracion" className="text-emerald-800 underline">Administración</Link><h1 className="text-3xl font-bold">Solicitudes de datos personales</h1>
            <p>Revisa identidad, calendario y actuaciones antes de responder. Información: {plazos.informacion} días hábiles; acceso: {plazos.acceso}; rectificación, cancelación y oposición: {plazos.rectificacion}. Documenta subsanaciones o ampliaciones y su comunicación. No declares realizado un borrado por cambiar el estado de esta bandeja.</p>
            {solicitudes.data.map(s => <Atender key={s.id} solicitud={s} />)}
            {solicitudes.data.length === 0 && <p>No hay solicitudes registradas.</p>}
            <nav className="flex gap-5">{solicitudes.current_page > 1 && <Link href={`?page=${solicitudes.current_page - 1}`}>Anterior</Link>}<span>Página {solicitudes.current_page} de {solicitudes.last_page}</span>{solicitudes.current_page < solicitudes.last_page && <Link href={`?page=${solicitudes.current_page + 1}`}>Siguiente</Link>}</nav>
        </div>
    </main>;
}
