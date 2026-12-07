import { Head, Link, router, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { limpiarColas } from '@/lib/cola-evidencias';
import { ContenidoAviso, type Aviso } from './aviso';

type Historial = { version: string; accion: string; registrado_en: string };
export type SolicitudDerecho = { id: number; codigo: string; tipo: string; detalle: string; estado: string; respuesta: string | null; created_at: string; respondida_en: string | null };
export default function MisDatos({ aviso, vigente, historial, solicitudes, plazos }: { aviso: Aviso; vigente: boolean; historial: Historial[]; solicitudes: SolicitudDerecho[]; plazos: Record<string, number> }) {
    const form = useForm({ terms: false, privacy_consent: false });
    const solicitud = useForm({ tipo: 'acceso', detalle: '' });
    return <main className="min-h-screen bg-slate-50 px-5 py-8 text-slate-950"><Head title="Privacidad y mis datos" />
        <article className="mx-auto max-w-4xl space-y-7 rounded-xl border border-slate-200 bg-white p-6">
            <nav className="flex flex-wrap gap-5 text-sm text-emerald-800"><Link href="/dashboard">Inicio</Link><Link href="/settings/profile">Mi perfil</Link></nav>
            <h1 className="text-3xl font-bold">Privacidad y mis datos</h1>
            <p className="font-semibold">{vigente ? 'Autorización vigente para el aviso actual.' : 'Lee el aviso y decide si autorizas el tratamiento para continuar con el servicio.'}</p>
            <ContenidoAviso aviso={aviso} />
            {!vigente && <form className="space-y-4 border-t border-slate-200 pt-5" onSubmit={e => { e.preventDefault(); form.post('/privacidad/aceptacion'); }}>
                <label className="flex gap-3"><input type="checkbox" checked={form.data.terms} onChange={e => form.setData('terms', e.target.checked)} />He leído las condiciones: AgroRuta organiza evidencias y no sustituye a las entidades certificadoras.</label><InputError message={form.errors.terms} />
                <label className="flex gap-3"><input type="checkbox" checked={form.data.privacy_consent} onChange={e => form.setData('privacy_consent', e.target.checked)} />Autorizo el tratamiento descrito para el servicio solicitado y puedo revocar esta autorización.</label><InputError message={form.errors.privacy_consent} />
                <button disabled={form.processing} className="rounded-lg bg-emerald-800 px-5 py-3 text-white">Registrar mi decisión</button>
            </form>}
            {vigente && <button className="rounded-lg border border-slate-400 px-4 py-3" onClick={async () => { await limpiarColas().catch(() => undefined); router.post('/privacidad/revocacion'); }}>Revocar autorización de tratamiento</button>}
            <section className="space-y-4 border-t border-slate-200 pt-5"><h2 className="text-xl font-semibold">Ejercer mis derechos</h2>
                <a href="/privacidad/exportacion" className="inline-block rounded-lg border border-emerald-800 px-4 py-3 text-emerald-900">Descargar mis datos principales en JSON</a>
                <p className="text-sm">Puedes solicitar información, acceso, rectificación, cancelación, oposición o portabilidad. No adjuntes aquí licencias, contraseñas ni documentos de terceros. Se verificará tu identidad cuando sea necesario.</p>
                <form className="space-y-3" onSubmit={e => { e.preventDefault(); solicitud.post('/privacidad/solicitudes', { onSuccess: () => solicitud.reset('detalle') }); }}>
                    <label className="block">Derecho solicitado<select className="mt-1 block w-full rounded border p-2" value={solicitud.data.tipo} onChange={e => solicitud.setData('tipo', e.target.value)}>{Object.keys(plazos).map(t => <option key={t} value={t}>{t}</option>)}</select></label>
                    <p className="text-sm">Referencia inicial: {plazos[solicitud.data.tipo]} días hábiles desde el día siguiente de la presentación. El responsable debe verificar el cómputo, subsanación y eventuales ampliaciones comunicadas. La recepción no significa aprobación automática.</p>
                    <label className="block">Describe qué necesitas<textarea className="mt-1 block min-h-24 w-full rounded border p-3" value={solicitud.data.detalle} maxLength={3000} onChange={e => solicitud.setData('detalle', e.target.value)} /></label><InputError message={solicitud.errors.detalle} />
                    <button disabled={solicitud.processing} className="rounded-lg bg-emerald-800 px-4 py-3 text-white">Registrar solicitud de derechos</button>
                </form>
                <h3 className="font-semibold">Mis solicitudes</h3>{solicitudes.length === 0 ? <p>No hay solicitudes registradas.</p> : solicitudes.map(s => <article key={s.id} className="space-y-2 border-t border-slate-200 py-3"><p className="font-semibold">{s.tipo} · {s.estado} · {new Date(s.created_at).toLocaleDateString('es-PE')}</p><p className="break-all text-xs">Código: {s.codigo}</p><p>{s.detalle}</p>{s.respuesta && <p className="rounded bg-slate-50 p-3">Respuesta del responsable: {s.respuesta}</p>}</article>)}
            </section>
            <section><h2 className="mb-3 text-xl font-semibold">Historial de decisiones</h2>
                {historial.length === 0 ? <p>No hay decisiones registradas. No se atribuye una aceptación a cuentas anteriores.</p> : <ul className="space-y-2">{historial.map((h, i) => <li key={i}>{h.registrado_en} · {h.accion === 'otorgado' ? 'Autorización otorgada' : 'Autorización revocada'} · {h.version}</li>)}</ul>}
            </section>
        </article>
    </main>;
}
