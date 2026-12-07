export type Rol = 'agricultor' | 'asesor' | 'administrador';
export type PrioridadCaso = 'baja' | 'media' | 'alta' | 'critica';
export type EstadoCaso =
    | 'abierto'
    | 'en_atencion'
    | 'esperando_agricultor'
    | 'resuelto'
    | 'cerrado';
export type ArchivoDisponible = {
    referencia: string;
    nombre: string;
    origen?: string;
    predio_id?: number | null;
};
export type CasoResumen = {
    id: number;
    codigo: string;
    asunto: string;
    estado: EstadoCaso;
    prioridad?: PrioridadCaso;
    tema?: string;
    agricultor?: string;
    asesor?: string | null;
    sin_leer?: boolean;
    fecha?: string;
};
export type Caso = CasoResumen & {
    sla: {
        politica: string | null;
        respuesta: MedicionSla;
        resolucion: MedicionSla;
    };
    revision: number;
    asesor_id: number | null;
    solicitante_activo: boolean;
    contexto: {
        tipo: string;
        nombre?: string;
        codigo?: string;
        cultivo?: string;
        variedad?: string;
        mercado?: string;
        version?: string;
        guia?: { resumen?: string };
    } | null;
    mensajes: { id: number; autor: string; cuerpo: string; fecha: string }[];
    eventos: {
        id: number;
        autor: string;
        tipo: string;
        datos: Record<string, unknown>;
        fecha: string;
    }[];
    documentos: {
        id: number;
        nombre: string;
        revocado: boolean;
        disponible: boolean;
        puede_descargar: boolean;
        url_propietario?: string | null;
    }[];
    puede_responder: boolean;
    puede_compartir: boolean;
};
export type MedicionSla = {
    estado: 'en_plazo' | 'vencido' | 'pendiente' | 'cancelado' | 'sin_medicion';
    objetivo_minutos: number | null;
    limite: string | null;
    atendido_en: string | null;
};
export type ResumenSla = {
    dias: number;
    total: number;
    respuesta: Record<MedicionSla['estado'], number>;
    resolucion: Record<MedicionSla['estado'], number>;
};
export type Pagina<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
    current_page: number;
};
export type UsuarioEquipo = {
    solicitudes_soporte_count: number;
    casos_asignados_count: number;
    abiertos_count: number;
    id: number;
    name: string;
    email: string;
    rol: Rol;
    estado_cuenta: string;
    created_at: string;
    ultima_solicitud_en?: string | null;
    ultimo_caso_en?: string | null;
};
export type Fuente = {
    id: number;
    codigo: string;
    autoridad: string;
    titulo: string;
    url: string | null;
    estado_revision: string;
    verificada_en: string | null;
    vigente_desde: string | null;
    vigente_hasta: string | null;
    versiones_requisito_count?: number;
    versiones_activas_count?: number;
};
export type VersionRegla = {
    id: number;
    version: string;
    estado_catalogo: string;
    fuente_regulatoria_id: number;
    tipo_regla: string;
    explicacion: string;
    etapa_codigo: string;
    etapa_nombre: string;
    etapa_descripcion: string | null;
    orden_etapa: number;
    orden_paso: number;
    condiciones: Record<string, string[]> | null;
    dependencias: string[] | null;
    evidencias_esperadas: string[] | null;
    configuracion_costo: {
        tipo?: string;
        monto_fijo?: number;
        base?: number;
        por_hectarea?: number;
        formula?: string;
        moneda?: string;
    };
    vigente_desde: string | null;
    vigente_hasta: string | null;
    instruccion_productor?: { resumen?: string };
    publicado_en?: string | null;
    motivo_publicacion?: string | null;
};
export type Catalogo = {
    id: number;
    codigo: string;
    nombre: string;
    categoria: string;
    versiones: VersionRegla[];
};
