import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type OpcionesConfirmacion = {
    titulo?: string;
    etiquetaConfirmar?: string;
    destructiva?: boolean;
};

export function useConfirmation() {
    const [accion, setAccion] = useState<
        (OpcionesConfirmacion & { mensaje: string; aceptar: () => void }) | null
    >(null);

    const confirmar = (
        mensaje: string,
        aceptar: () => void,
        opciones: OpcionesConfirmacion = {},
    ) => setAccion({ mensaje, aceptar, ...opciones });

    const dialogo = (
        <Dialog
            open={accion !== null}
            onOpenChange={(abierto) => {
                if (!abierto) setAccion(null);
            }}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {accion?.titulo ?? 'Confirmar acción'}
                    </DialogTitle>
                    <DialogDescription className="break-words">
                        {accion?.mensaje}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => setAccion(null)}
                    >
                        Cancelar
                    </Button>
                    <Button
                        type="button"
                        variant={
                            accion?.destructiva ? 'destructive' : 'default'
                        }
                        onClick={() => {
                            const aceptar = accion?.aceptar;
                            setAccion(null);
                            aceptar?.();
                        }}
                    >
                        {accion?.etiquetaConfirmar ?? 'Confirmar'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );

    return { confirmar, dialogo };
}
