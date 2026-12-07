import { Head, Link } from '@inertiajs/react';

export type Aviso = {
    version: string; demostracion: boolean; responsable: string; domicilio: string; contacto: string;
    proveedores: string; conservacion: string; finalidad: string; datos: string; acceso: string;
    derechos: string; limites: string; dispositivo: string; base: string;
};

export function ContenidoAviso({ aviso }: { aviso: Aviso }) {
    const secciones = [
        ['Para qué usamos la información', aviso.finalidad], ['Qué información se aporta', aviso.datos],
        ['Fundamento y elección', aviso.base], ['Quién puede acceder', aviso.acceso],
        ['Conservación y retirada', aviso.conservacion], ['Tus derechos', aviso.derechos],
        ['Archivos en este dispositivo', aviso.dispositivo], ['Usos que no se realizan', aviso.limites],
    ];
    return <div className="space-y-5 text-sm leading-relaxed text-slate-700">
        <p>Versión del aviso: <strong>{aviso.version}</strong>.</p>
        {aviso.demostracion && <p className="font-semibold text-amber-900">Entorno de demostración. Usa únicamente datos y documentos ficticios. La operación con agricultores reales requiere identificar al responsable y completar sus obligaciones.</p>}
        <p><strong>Responsable:</strong> {aviso.responsable || 'Operación real no habilitada: responsable por designar.'}<br />
            <strong>Domicilio:</strong> {aviso.domicilio || 'Pendiente para operación real.'}<br />
            <strong>Contacto de privacidad:</strong> {aviso.contacto || 'En esta demostración puedes usar Privacidad y mis datos; el canal operativo real está pendiente.'}</p>
        {secciones.map(([titulo, texto]) => <section key={titulo}><h2 className="mb-1 text-base font-semibold text-slate-950">{titulo}</h2><p>{texto}</p></section>)}
        <section><h2 className="font-semibold text-slate-950">Alojamiento y proveedores</h2><p>{aviso.proveedores || 'Demostración local en Docker. Proveedores, ubicación y transferencias del entorno real pendientes de definir.'}</p></section>
        <p>Marco de referencia: Ley peruana 29733 y Reglamento aprobado por DS 016-2024-JUS. AgroRuta organiza copias; no acredita autenticidad, licencias o aprobación oficial.</p>
    </div>;
}

export default function AvisoPage({ aviso }: { aviso: Aviso }) {
    return <main className="min-h-screen bg-slate-50 px-5 py-10"><Head title="Privacidad de AgroRuta" />
        <article className="mx-auto max-w-3xl space-y-6 rounded-xl border border-slate-200 bg-white p-7">
            <Link href="/" className="text-emerald-800 underline">Volver a AgroRuta</Link>
            <h1 className="text-3xl font-bold text-slate-950">Privacidad y tratamiento de datos</h1>
            <ContenidoAviso aviso={aviso} />
        </article>
    </main>;
}
