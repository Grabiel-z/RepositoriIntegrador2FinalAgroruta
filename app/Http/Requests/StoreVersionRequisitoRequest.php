<?php

namespace App\Http\Requests;

use App\Enums\RolUsuario;
use Illuminate\Foundation\Http\FormRequest;

class StoreVersionRequisitoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(RolUsuario::Administrador) === true;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $rules = [
            'version' => ['required', 'string', 'max:40', 'regex:/^[a-zA-Z0-9._-]+$/'], 'fuente_regulatoria_id' => ['required', 'integer', 'exists:fuentes_regulatorias,id'],
            'tipo_regla' => ['required', 'in:oficial_base,oficial_condicional,comercial_condicional,informativo'],
            'explicacion' => ['required', 'string', 'min:10', 'max:5000'], 'instruccion_resumen' => ['nullable', 'string', 'max:2000'],
            'etapa_codigo' => ['required', 'string', 'max:80'], 'etapa_nombre' => ['required', 'string', 'max:150'], 'etapa_descripcion' => ['nullable', 'string', 'max:1000'],
            'orden_etapa' => ['required', 'integer', 'min:1', 'max:20'], 'orden_paso' => ['required', 'integer', 'min:1', 'max:100'],
            'condiciones' => ['sometimes', 'array:cultivos,variedades,presentaciones,destinos,perfiles_comprador'],
            'dependencias' => ['sometimes', 'array', 'max:15'], 'dependencias.*' => ['string', 'exists:catalogo_requisitos,codigo', 'distinct'],
            'evidencias_esperadas' => ['sometimes', 'array', 'max:30'], 'evidencias_esperadas.*' => ['string', 'max:200'],
            'vigente_desde' => ['nullable', 'date'], 'vigente_hasta' => ['nullable', 'date', 'after_or_equal:vigente_desde'],
            'configuracion_costo' => ['required', 'array:tipo,moneda,monto_fijo,base,por_hectarea,formula,requiere_revision,vigente_hasta'],
            'configuracion_costo.tipo' => ['required', 'in:no_disponible,estimado'],
            'configuracion_costo.moneda' => ['sometimes', 'in:PEN,USD'],
            'configuracion_costo.monto_fijo' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'configuracion_costo.base' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'configuracion_costo.por_hectarea' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'configuracion_costo.formula' => ['nullable', 'in:base_mas_hectareas'],
            'configuracion_costo.requiere_revision' => ['sometimes', 'boolean'],
            'configuracion_costo.vigente_hasta' => ['nullable', 'date'],
        ];
        foreach (['cultivos', 'variedades', 'presentaciones', 'destinos', 'perfiles_comprador'] as $campo) {
            $rules['condiciones.'.$campo] = ['sometimes', 'array', 'max:20'];
            $rules['condiciones.'.$campo.'.*'] = ['string', 'max:100', 'distinct'];
        }

        return $rules;
    }
}
