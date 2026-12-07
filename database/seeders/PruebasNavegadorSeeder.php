<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class PruebasNavegadorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        for ($numero = 1; $numero <= 7; $numero++) {
            /** @var array<string, mixed> $atributos */
            $atributos = User::factory()->raw([
                'email' => "prueba{$numero}@agroruta.test",
                'name' => "Productor de prueba {$numero}",
                'dni' => '9900000'.$numero,
                'unidad_productiva' => "Fundo de prueba {$numero}",
                'distrito' => 'Chulucanas',
            ]);

            User::updateOrCreate(
                ['dni' => '9900000'.$numero],
                $atributos,
            );
        }
    }
}
