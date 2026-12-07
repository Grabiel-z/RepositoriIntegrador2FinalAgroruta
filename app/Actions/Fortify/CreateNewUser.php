<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\Privacidad\AvisoPrivacidad;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'dni' => ['nullable', 'string', 'max:12', 'unique:users,dni'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'unidad_productiva' => ['nullable', 'string', 'max:255'],
            'distrito' => ['nullable', 'string', 'max:100'],
            'password' => $this->passwordRules(),
            'terms' => ['required', 'accepted'],
            'privacy_consent' => ['required', 'accepted'],
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $usuario = User::create([
                'name' => (string) $input['name'],
                'email' => (string) $input['email'],
                'dni' => ! empty($input['dni']) ? (string) $input['dni'] : null,
                'telefono' => ! empty($input['telefono']) ? (string) $input['telefono'] : null,
                'unidad_productiva' => ! empty($input['unidad_productiva']) ? (string) $input['unidad_productiva'] : null,
                'distrito' => ! empty($input['distrito']) ? (string) $input['distrito'] : null,
                'password' => (string) $input['password'],
            ]);
            app(AvisoPrivacidad::class)->registrar($usuario, true);

            return $usuario->refresh();
        });
    }
}
