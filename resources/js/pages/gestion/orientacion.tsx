import { Workspace, Section } from '@/components/gestion';
export default function Orientacion() {
    return (
        <Workspace
            title="Ayuda del equipo"
            description="Cómo orientar al agricultor y cuidar su expediente."
        >
            <Section title="Administrador">
                <p>
                    Revisa la cola sin asignar, abre la solicitud y elige un
                    asesor activo. Reasigna con un motivo cuando sea necesario.
                    El agricultor deberá compartir sus documentos nuevamente si
                    cambia de asesor.
                </p>
                <p>
                    Gestiona cuentas del equipo, fuentes y borradores del
                    catálogo. Revisa las diferencias y simula la ruta guardada
                    antes de publicar. Las rutas ya generadas conservan sus
                    expedientes.
                </p>
            </Section>
            <Section title="Asesor de soporte">
                <p>
                    Abre tus casos asignados, lee el contexto y responde con
                    instrucciones concretas. Solicita información con «Esperar
                    al agricultor» y explica el resultado con «Proponer
                    solución».
                </p>
                <p>
                    Solo puedes descargar los archivos que el agricultor
                    comparte expresamente. El acceso termina al retirar el
                    permiso, cambiar la asignación o proponer una solución. Una
                    reapertura requiere compartirlos nuevamente.
                </p>
            </Section>
            <Section title="Límites de la orientación">
                <p>
                    La atención no aprueba certificaciones ni completa
                    requisitos del agricultor. Confirma la fuente y su vigencia
                    antes de indicar un trámite. El MVP prioriza mango Edward
                    fresco hacia Estados Unidos; otras combinaciones tienen
                    cobertura parcial.
                </p>
                <p>
                    AgroRuta no sustituye a SENASA, VUCE ni a una entidad
                    certificadora. El agricultor conserva el control de sus
                    documentos y confirma si la solución le ayuda.
                </p>
            </Section>
        </Workspace>
    );
}
