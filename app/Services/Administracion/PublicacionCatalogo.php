<?php

namespace App\Services\Administracion;

use App\Models\CatalogoRequisito;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Models\VersionRequisito;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublicacionCatalogo
{
    /** @param array<string,mixed> $datos */
    public function guardar(User $actor, CatalogoRequisito $catalogo, ?VersionRequisito $version, array $datos): VersionRequisito
    {
        return DB::transaction(function () use ($actor, $catalogo, $version, $datos): VersionRequisito {
            CatalogoRequisito::whereKey($catalogo->id)->lockForUpdate()->firstOrFail();
            if ($version) {
                $version = VersionRequisito::whereKey($version->id)->lockForUpdate()->firstOrFail();
                abort_unless($version->catalogo_requisito_id === $catalogo->id && $version->estado_catalogo === 'borrador', 422, 'Solo se editan borradores. Crea una nueva versión.');
            }
            $duplicado = VersionRequisito::where('catalogo_requisito_id', $catalogo->id)->where('version', $datos['version']);
            if ($version) {
                $duplicado->whereKeyNot($version->id);
            }
            if ($duplicado->exists()) {
                throw ValidationException::withMessages(['version' => 'Esta versión ya existe.']);
            }
            $version ??= new VersionRequisito(['catalogo_requisito_id' => $catalogo->id]);
            $resumen = $datos['instruccion_resumen'] ?? '';
            unset($datos['instruccion_resumen']);
            $version->fill($datos);
            $version->estado_catalogo = 'borrador';
            if ($resumen !== '') {
                $version->instruccion_productor = [...($version->instruccion_productor ?? []), 'resumen' => $resumen];
            }
            $version->forceFill(['gestion_administrativa' => true])->save();
            $catalogo->forceFill(['gestion_administrativa' => true])->save();
            RegistroAuditoria::registrar($actor, 'Borrador guardado', $version);

            return $version;
        }, 3);
    }

    public function publicar(User $actor, VersionRequisito $version, string $motivo): void
    {
        DB::transaction(function () use ($actor, $version, $motivo): void {
            CatalogoRequisito::orderBy('id')->lockForUpdate()->get();
            $actual = VersionRequisito::with('fuenteRegulatoria', 'catalogoRequisito')->whereKey($version->id)->lockForUpdate()->firstOrFail();
            if (! in_array($actual->estado_catalogo, ['borrador', 'pendiente_confirmacion'], true)) {
                throw ValidationException::withMessages(['publicacion' => 'Solo se publica un borrador o una versión pendiente de confirmación.']);
            }
            $fuente = $actual->fuenteRegulatoria;
            if (! $fuente || $fuente->estado_revision !== 'vigente' || ! $fuente->verificada_en || ! $fuente->url || ($fuente->vigente_hasta && $fuente->vigente_hasta->copy()->endOfDay()->isPast()) || ($fuente->vigente_desde && $fuente->vigente_desde->isFuture())) {
                throw ValidationException::withMessages(['publicacion' => 'La fuente debe estar revisada, vigente y tener enlace y fecha de verificación.']);
            }
            if (($actual->vigente_desde && $actual->vigente_desde->isFuture()) || ($actual->vigente_hasta && $actual->vigente_hasta->copy()->endOfDay()->isPast())) {
                throw ValidationException::withMessages(['publicacion' => 'Publica una versión vigente hoy. Las versiones futuras pueden permanecer en borrador.']);
            }
            $dentroDelMvp = collect(config()->array('gestion.rutas_priorizadas'))->contains(function (array $perfil) use ($actual): bool {
                foreach (['cultivos' => 'cultivo', 'variedades' => 'variedad', 'presentaciones' => 'presentacion', 'destinos' => 'pais_destino_codigo'] as $condicion => $campo) {
                    $valores = $actual->condiciones[$condicion] ?? [];
                    if ($valores !== [] && ! in_array($perfil[$campo], $valores, true)) {
                        return false;
                    }
                }

                return true;
            });
            if (! $dentroDelMvp) {
                throw ValidationException::withMessages(['publicacion' => 'El perfil de esta versión no corresponde a las rutas priorizadas del MVP. Amplía el alcance acordado antes de publicarla.']);
            }
            $codigo = $actual->catalogoRequisito->codigo;
            $grafo = [];
            foreach (VersionRequisito::with('catalogoRequisito')->where('estado_catalogo', 'activo')->get() as $regla) {
                $grafo[$regla->catalogoRequisito->codigo] = array_values(array_unique([...($grafo[$regla->catalogoRequisito->codigo] ?? []), ...($regla->dependencias ?? [])]));
            }
            $grafo[$codigo] = $actual->dependencias ?? [];
            $visitando = [];
            $visitados = [];
            $this->visitar($codigo, $grafo, $visitando, $visitados);
            foreach (VersionRequisito::where('catalogo_requisito_id', $actual->catalogo_requisito_id)->where('estado_catalogo', 'activo')->lockForUpdate()->get() as $otra) {
                if (! $this->solapa($actual, $otra)) {
                    continue;
                }
                if (! $this->mismoPerfil($actual, $otra)) {
                    throw ValidationException::withMessages(['publicacion' => 'Hay otra versión activa con alcance superpuesto. Ajusta sus perfiles antes de publicar.']);
                }
                $otra->forceFill(['estado_catalogo' => 'deshabilitado', 'gestion_administrativa' => true])->save();
            }
            $actual->forceFill(['estado_catalogo' => 'activo', 'gestion_administrativa' => true, 'publicado_por' => $actor->id, 'publicado_en' => now(), 'motivo_publicacion' => $motivo])->save();
            RegistroAuditoria::registrar($actor, 'Versión publicada', $actual, ['version' => $actual->version, 'motivo' => $motivo]);
        }, 3);
    }

    /** @param array<string,array<int,string>> $grafo
     * @param array<string,bool> $visitando
     * @param array<string,bool> $visitados */
    private function visitar(string $codigo, array $grafo, array &$visitando, array &$visitados): void
    {
        if (isset($visitando[$codigo])) {
            throw ValidationException::withMessages(['publicacion' => 'Las dependencias contienen un ciclo.']);
        }
        if (isset($visitados[$codigo])) {
            return;
        }
        $visitando[$codigo] = true;
        foreach ($grafo[$codigo] ?? [] as $dependencia) {
            if (! isset($grafo[$dependencia])) {
                throw ValidationException::withMessages(['publicacion' => 'La dependencia '.$dependencia.' no tiene una versión activa.']);
            }
            $this->visitar($dependencia, $grafo, $visitando, $visitados);
        }
        unset($visitando[$codigo]);
        $visitados[$codigo] = true;
    }

    private function solapa(VersionRequisito $a, VersionRequisito $b): bool
    {
        if ($a->vigente_hasta && $b->vigente_desde && $a->vigente_hasta->lt($b->vigente_desde)) {
            return false;
        }
        if ($b->vigente_hasta && $a->vigente_desde && $b->vigente_hasta->lt($a->vigente_desde)) {
            return false;
        }
        foreach (['cultivos', 'variedades', 'presentaciones', 'destinos', 'perfiles_comprador'] as $clave) {
            $va = $a->condiciones[$clave] ?? [];
            $vb = $b->condiciones[$clave] ?? [];
            if ($va !== [] && $vb !== [] && array_intersect($va, $vb) === []) {
                return false;
            }
        }

        return true;
    }

    private function mismoPerfil(VersionRequisito $a, VersionRequisito $b): bool
    {
        foreach (['cultivos', 'variedades', 'presentaciones', 'destinos', 'perfiles_comprador'] as $clave) {
            $va = $a->condiciones[$clave] ?? [];
            $vb = $b->condiciones[$clave] ?? [];
            sort($va);
            sort($vb);
            if ($va !== $vb) {
                return false;
            }
        }

        return true;
    }
}
