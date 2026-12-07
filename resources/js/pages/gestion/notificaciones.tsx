import { Link } from '@inertiajs/react';
import {
    Workspace,
    Section,
    Pagination,
    fecha,
    secondaryClass,
} from '@/components/gestion';
import { leer } from '@/routes/notificaciones';
import type { Pagina } from '@/types/soporte';
type Aviso = {
    id: string;
    data: { codigo: string; texto: string };
    read_at: string | null;
    created_at: string;
};
export default function Notificaciones({ avisos }: { avisos: Pagina<Aviso> }) {
    return (
        <Workspace
            title="Notificaciones"
            description="Avisos sobre solicitudes, atención y vigencia documental."
        >
            <Section>
                {avisos.data.length === 0 && <p>No tienes avisos todavía.</p>}
                {avisos.data.map((aviso) => (
                    <article
                        key={aviso.id}
                        className="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 py-4"
                    >
                        <div>
                            <p className="font-semibold">{aviso.data.texto}</p>
                            <p className="text-sm text-slate-600">
                                {aviso.data.codigo} · {fecha(aviso.created_at)}{' '}
                                · {aviso.read_at ? 'Leído' : 'Nuevo'}
                            </p>
                        </div>
                        <Link
                            className={secondaryClass}
                            href={leer(aviso.id)}
                            as="button"
                        >
                            Ver aviso
                        </Link>
                    </article>
                ))}
                <Pagination pagina={avisos} />
            </Section>
        </Workspace>
    );
}
