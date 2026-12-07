<?php

namespace App\Http\Requests;

use App\Enums\RolUsuario;
use App\Models\SolicitudSoporte;
use App\Services\Seguimiento\ArchivosExpediente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSolicitudSoporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(RolUsuario::Agricultor) === true;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return ['predio_id' => ['nullable', 'integer'], 'archivos' => ['sometimes', 'array', 'max:3'], 'archivos.*' => ArchivosExpediente::reglas()['archivo'], 'tema' => ['required', 'in:app,requisito,documentos,certificacion,otro'], 'prioridad' => ['nullable', Rule::in(SolicitudSoporte::PRIORIDADES)], 'asunto' => ['required', 'string', 'min:5', 'max:150'],
            'cuerpo' => ['required', 'string', 'min:10', 'max:3000'], 'identificador_envio' => ['required', 'uuid'],
            'requisito_roadmap_id' => ['nullable', 'integer', 'prohibits:certificacion_id'], 'certificacion_id' => ['nullable', 'integer'],
            'documentos' => ['sometimes', 'array', 'max:3'], 'documentos.*' => ['string', 'regex:/^(requisito|certificacion|adjunto):[1-9][0-9]*$/', 'distinct'],
            'consentimiento' => [Rule::when((is_array($this->input('documentos')) && count($this->input('documentos')) > 0) || count((array) $this->file('archivos', [])) > 0, ['required', 'accepted'], ['nullable', 'boolean'])]];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (count((array) $this->input('documentos', [])) + count((array) $this->file('archivos', [])) > 3) {
                $validator->errors()->add('archivos', 'Selecciona como máximo tres documentos en total.');
            }
        }];
    }
}
