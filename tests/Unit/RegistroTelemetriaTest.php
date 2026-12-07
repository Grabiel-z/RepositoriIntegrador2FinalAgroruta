<?php

use App\Services\Monitoreo\RegistroTelemetria;

test('el registro separado conserva eventos completos sin Laravel ni base de datos', function () {
    $path = sys_get_temp_dir().'/telemetria-'.bin2hex(random_bytes(8));
    $writer = new RegistroTelemetria(true, $path, 'testing', '00000000-0000-4000-8000-000000000001');
    $writer->emit('test_case', ['suite' => 'Unit', 'outcome' => 'passed']);
    $writer->emit('test_case', ['suite' => 'Unit', 'outcome' => 'failed']);
    $file = glob($path.'/events/*.ndjson')[0];
    $rows = array_map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR), file($file, FILE_IGNORE_NEW_LINES));
    expect($rows)->toHaveCount(2)->and($rows[0]['run_id'])->toBe('00000000-0000-4000-8000-000000000001')->and($rows[1]['outcome'])->toBe('failed');
    unlink($file);
    rmdir($path.'/events');
    rmdir($path);
});

test('desactivar el monitoreo evita crear archivos y un almacenamiento no disponible no lanza errores', function () {
    $path = sys_get_temp_dir().'/telemetria-'.bin2hex(random_bytes(8));
    (new RegistroTelemetria(false, $path, 'testing'))->emit('http', []);
    expect(is_dir($path))->toBeFalse();
    (new RegistroTelemetria(true, '/dev/null/imposible', 'testing'))->emit('http', []);
    expect(true)->toBeTrue();
});
