<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMensajeSoporteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return ['cuerpo' => ['required', 'string', 'min:1', 'max:3000'], 'identificador_envio' => ['required', 'uuid'], 'revision' => ['required', 'integer', 'min:1']];
    }
}
