<?php

namespace App\Services\Roadmap;

use App\Models\Predio;
use App\Models\VersionRequisito;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class RoadmapRuleEngine
{
    /**
     * Evalúa el catálogo activo para el perfil de exportación de un predio.
     *
     * @return array<int, array<string, mixed>>
     */
    public function generate(Predio $predio): array
    {
        $profile = $this->resolveProfile($predio);

        $rules = VersionRequisito::query()
            ->with(['catalogoRequisito', 'fuenteRegulatoria'])
            ->where('estado_catalogo', 'activo')
            ->where(function ($query): void {
                $query->whereNull('vigente_desde')->orWhere('vigente_desde', '<=', today());
            })
            ->where(function ($query): void {
                $query->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', today());
            })
            ->get()
            ->filter(fn (VersionRequisito $rule): bool => $this->hasUsableSource($rule))
            ->filter(fn (VersionRequisito $rule): bool => $this->appliesTo($rule, $profile))
            ->values();

        return $this->evaluate($predio, $rules);
    }

    /** @return array<int, array<string, mixed>> */
    public function preview(Predio $predio, VersionRequisito $version): array
    {
        $rules = VersionRequisito::with(['catalogoRequisito', 'fuenteRegulatoria'])
            ->where('estado_catalogo', 'activo')->where('catalogo_requisito_id', '!=', $version->catalogo_requisito_id)
            ->where(fn ($q) => $q->whereNull('vigente_desde')->orWhere('vigente_desde', '<=', today()))
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', today()))->get();
        $rules->push($version->load('catalogoRequisito', 'fuenteRegulatoria'));
        $profile = $this->resolveProfile($predio);
        $rules = $rules->filter(fn (VersionRequisito $rule): bool => $this->hasUsableSource($rule) && $this->appliesTo($rule, $profile));

        return $this->evaluate($predio, $rules);
    }

    /**
     * @param  Collection<int, VersionRequisito>  $rules
     * @return array<int, array<string, mixed>>
     */
    private function evaluate(Predio $predio, Collection $rules): array
    {
        $profile = $this->resolveProfile($predio);
        $applicableCodes = $rules->map(fn (VersionRequisito $rule): string => $rule->catalogoRequisito->codigo)->all();

        return $rules
            ->filter(fn (VersionRequisito $rule): bool => $this->dependenciesAreApplicable($rule, $applicableCodes))
            ->map(fn (VersionRequisito $rule): array => $this->toRoadmapRequirement($rule, $predio, $profile))
            ->values()
            ->all();
    }

    /**
     * Distingue un catálogo sin inicializar de una regla que fue descartada por
     * una fuente vencida. El primer caso puede usar la compatibilidad antigua;
     * el segundo debe conservar el resultado seguro del catálogo.
     */
    public function hasActiveCatalogFor(Predio $predio): bool
    {
        $profile = $this->resolveProfile($predio);

        return VersionRequisito::query()
            ->where('estado_catalogo', 'activo')
            ->where(function ($query): void {
                $query->whereNull('vigente_desde')->orWhere('vigente_desde', '<=', today());
            })
            ->where(function ($query): void {
                $query->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', today());
            })
            ->get()
            ->contains(fn (VersionRequisito $rule): bool => $this->appliesTo($rule, $profile));
    }

    private function hasUsableSource(VersionRequisito $rule): bool
    {
        $source = $rule->fuenteRegulatoria;

        if ($source === null) {
            return false;
        }

        $validUntil = $source->vigente_hasta;

        return $source->estado_revision === 'vigente'
            && ($source->vigente_desde === null || ! $source->vigente_desde->isFuture())
            && ($validUntil === null || ! CarbonImmutable::parse((string) $validUntil)->endOfDay()->isPast());
    }

    /** @param array<int, string> $applicableCodes */
    private function dependenciesAreApplicable(VersionRequisito $rule, array $applicableCodes): bool
    {
        foreach ($this->stringList($rule->dependencias) as $dependency) {
            if (! in_array($dependency, $applicableCodes, true)) {
                return false;
            }
        }

        return true;
    }

    /** @return array<string, string|null> */
    private function resolveProfile(Predio $predio): array
    {
        return [
            'cultivo' => $predio->cultivo,
            'variedad' => $predio->variedad,
            'presentacion' => $predio->presentacion ?: 'fresco',
            'destino' => $predio->pais_destino_codigo ?: $this->legacyDestinationCode($predio->mercado_destino),
            'perfil_comprador' => $predio->perfil_comprador_codigo ?: $this->legacyBuyerProfileCode($predio->perfil_comprador),
        ];
    }

    /** @param array<string, string|null> $profile */
    private function appliesTo(VersionRequisito $rule, array $profile): bool
    {
        $conditions = $this->associativeArray($rule->condiciones);

        return $this->matchesList($conditions, 'cultivos', $profile['cultivo'])
            && $this->matchesList($conditions, 'variedades', $profile['variedad'])
            && $this->matchesList($conditions, 'presentaciones', $profile['presentacion'])
            && $this->matchesList($conditions, 'destinos', $profile['destino'])
            && $this->matchesList($conditions, 'perfiles_comprador', $profile['perfil_comprador']);
    }

    /** @param array<string, mixed> $conditions */
    private function matchesList(array $conditions, string $key, ?string $value): bool
    {
        $expectedValues = $this->stringList($conditions[$key] ?? []);

        if ($expectedValues === []) {
            return true;
        }

        return $value !== null && in_array($value, $expectedValues, true);
    }

    /**
     * Mantiene compatibilidad con predios creados antes de tener códigos estructurados.
     * Los nuevos formularios deben enviar pais_destino_codigo directamente.
     */
    private function legacyDestinationCode(string $market): ?string
    {
        return match (true) {
            str_starts_with($market, 'USA') => 'US',
            str_starts_with($market, 'Unión Europea & Reino Unido') => 'GB',
            str_starts_with($market, 'Unión Europea') => 'EU',
            str_starts_with($market, 'Canadá') => 'CA',
            str_starts_with($market, 'Chile') => 'CL',
            str_starts_with($market, 'China') => 'CN',
            str_starts_with($market, 'Japón') => 'JP',
            str_starts_with($market, 'Corea del Sur') => 'KR',
            str_starts_with($market, 'Mercado Nacional') => 'PE',
            default => null,
        };
    }

    /**
     * Compatibilidad estricta con los perfiles existentes. No se activa una regla
     * comercial por palabras sueltas: el formulario nuevo persiste un código explícito.
     */
    private function legacyBuyerProfileCode(string $buyerProfile): ?string
    {
        return match ($buyerProfile) {
            'Importador comercial estadounidense' => 'US_IMPORTER',
            'Supermercado Británico Tesco (GLOBALG.A.P. IFA v6 + GRASP + TESCO Nurture)' => 'UK_RETAIL',
            'Cadena Europea Ética y Sostenible (GLOBALG.A.P. + SMETA Sedex + Rainforest Alliance)' => 'EU_SUSTAINABLE',
            'Comercializador frontera' => 'NATIONAL',
            default => null,
        };
    }

    /**
     * @param  array<string, string|null>  $profile
     * @return array<string, mixed>
     */
    private function toRoadmapRequirement(VersionRequisito $rule, Predio $predio, array $profile): array
    {
        $catalog = $rule->catalogoRequisito;
        $source = $rule->fuenteRegulatoria;
        $dependencies = $this->stringList($rule->dependencias);
        $costConfiguration = $this->associativeArray($rule->configuracion_costo);
        $warnings = [];

        if ($costConfiguration === []) {
            $costConfiguration = ['tipo' => 'no_disponible'];
        }

        if (($costConfiguration['requiere_revision'] ?? false) === true) {
            $warnings[] = 'El costo es referencial y requiere validación antes de presentarlo como importe oficial.';
        }

        if ($this->costIsExpired($costConfiguration)) {
            $warnings[] = 'La vigencia del costo terminó; el monto se oculta hasta actualizar la fuente.';
        }

        return [
            'codigo_tramite' => $catalog->codigo,
            'nombre' => $catalog->nombre,
            'categoria' => $catalog->categoria,
            'estado' => $rule->estado_inicial,
            'dependencia_codigo' => $dependencies[0] ?? null,
            'dependencias' => $dependencies,
            // Un plazo oficial debe venir de una fuente vigente y de una fecha
            // real de trámite o campaña. No se calculan vencimientos sumando
            // días al momento en que el productor abre AgroRuta.
            'fecha_limite' => null,
            'costo_calculado' => $this->estimatedCost($rule, $predio),
            'documento_adjunto' => null,
            'version_requisito_id' => $rule->id,
            'origen_regla' => [
                'dependencias' => $dependencies,
                'catalogo_codigo' => $catalog->codigo,
                'version' => $rule->version,
                'tipo_regla' => $rule->tipo_regla,
                'perfil_evaluado' => $profile,
                'ruta' => [
                    'etapa_codigo' => $rule->etapa_codigo,
                    'etapa_nombre' => $rule->etapa_nombre,
                    'etapa_descripcion' => $rule->etapa_descripcion,
                    'orden_etapa' => $rule->orden_etapa,
                    'orden_paso' => $rule->orden_paso,
                ],
                'explicacion' => $rule->explicacion,
                'evidencias_esperadas' => $rule->evidencias_esperadas ?? [],
                'documentos_organizacion' => $rule->documentos_organizacion ?? [],
                'instruccion_productor' => $rule->instruccion_productor ?? [],
                'costo' => $costConfiguration,
                'advertencias' => $warnings,
                'fuente' => $source ? [
                    'autoridad' => $source->autoridad,
                    'titulo' => $source->titulo,
                    'url' => $source->url,
                    'estado_revision' => $source->estado_revision,
                    'verificada_en' => $source->verificada_en === null
                        ? null
                        : CarbonImmutable::parse((string) $source->verificada_en)->toDateString(),
                ] : null,
            ],
        ];
    }

    private function estimatedCost(VersionRequisito $rule, Predio $predio): float
    {
        $cost = $this->associativeArray($rule->configuracion_costo);

        if (($cost['tipo'] ?? null) !== 'estimado' || $this->costIsExpired($cost)) {
            return 0.0;
        }

        if (($cost['formula'] ?? null) === 'base_mas_hectareas') {
            return round(((float) ($cost['base'] ?? 0)) + ((float) $predio->hectareas * (float) ($cost['por_hectarea'] ?? 0)), 2);
        }

        return (float) ($cost['monto_fijo'] ?? 0);
    }

    /** @param array<string, mixed> $cost */
    private function costIsExpired(array $cost): bool
    {
        $validUntil = $cost['vigente_hasta'] ?? null;

        if (! is_string($validUntil) || $validUntil === '') {
            return false;
        }

        return CarbonImmutable::parse($validUntil)->endOfDay()->isPast();
    }

    /**
     * @return array<string, mixed>
     */
    private function associativeArray(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, is_string(...)));
    }
}
