<?php

use App\Models\DocumentoRequisito;
use App\Models\Predio;
use App\Models\RequisitoRoadmap;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** @return array{0: User, 1: RequisitoRoadmap} */
function productorConRequisito(): array
{
    $user = User::factory()->create();
    $predio = Predio::create([
        'user_id' => $user->id,
        'nombre_unidad' => 'Fundo Documentos',
        'cultivo' => 'Mango',
        'variedad' => 'Kent',
        'hectareas' => 2.5,
        'departamento' => 'Piura',
        'provincia' => 'Morropón',
        'distrito' => 'Chulucanas',
        'mercado_destino' => 'USA - Estados Unidos (USDA / APHIS)',
        'perfil_comprador' => 'Importador comercial estadounidense',
    ]);

    return [$user, RequisitoRoadmap::create([
        'predio_id' => $predio->id,
        'codigo_tramite' => 'SNS-024',
        'nombre' => 'Certificación fitosanitaria de lugar de producción',
        'categoria' => 'legal',
        'estado' => 'en_proceso',
        'costo_calculado' => 0,
    ])];
}

test('el productor puede guardar un documento privado en su paso', function () {
    Storage::fake('local');
    [$user, $requisito] = productorConRequisito();

    $response = $this->actingAs($user)->post(route('requisitos.documentos.store', $requisito), [
        'titulo' => 'Solicitud VUCE',
        'tipo_documento_codigo' => 'solicitud_vuce',
        'archivo' => UploadedFile::fake()->create('solicitud-vuce.pdf', 400, 'application/pdf'),
        'fecha_documento' => '2026-10-03',
        'fecha_vencimiento' => '2027-10-03',
    ]);

    $response->assertRedirect();

    $documento = DocumentoRequisito::firstOrFail();
    expect($documento->user_id)->toBe($user->id)
        ->and($documento->requisito_roadmap_id)->toBe($requisito->id)
        ->and($documento->titulo)->toBe('Solicitud VUCE')
        ->and($documento->tipo_documento_codigo)->toBe('solicitud_vuce');
    Storage::disk('local')->assertExists($documento->ruta_archivo);
});

test('solo acepta archivos permitidos y con un tamaño seguro', function () {
    Storage::fake('local');
    [$user, $requisito] = productorConRequisito();

    $response = $this->actingAs($user)->from(route('requisitos.show', $requisito->id))
        ->post(route('requisitos.documentos.store', $requisito), [
            'archivo' => UploadedFile::fake()->create('archivo.exe', 100, 'application/x-msdownload'),
        ]);

    $response->assertRedirect(route('requisitos.show', $requisito->id))
        ->assertSessionHasErrors('archivo');
    expect(DocumentoRequisito::count())->toBe(0);
});

test('un productor no puede descargar ni eliminar archivos de otro predio', function () {
    Storage::fake('local');
    [$owner, $requisito] = productorConRequisito();
    $path = 'expedientes/'.$owner->id.'/'.$requisito->id.'/solicitud.pdf';
    Storage::disk('local')->put($path, 'documento privado');
    $documento = DocumentoRequisito::create([
        'requisito_roadmap_id' => $requisito->id,
        'user_id' => $owner->id,
        'nombre_original' => 'solicitud.pdf',
        'ruta_archivo' => $path,
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 18,
    ]);
    $intruso = User::factory()->create();

    $this->actingAs($intruso)
        ->get(route('documentos.download', $documento))
        ->assertForbidden();

    $this->actingAs($intruso)
        ->delete(route('documentos.destroy', $documento))
        ->assertForbidden();

    expect(DocumentoRequisito::whereKey($documento->id)->exists())->toBeTrue();
    Storage::disk('local')->assertExists($path);
});

test('el dueño descarga y elimina un documento de su requisito', function () {
    Storage::fake('local');
    [$dueno, $requisito] = productorConRequisito();
    $ruta = "expedientes/{$dueno->id}/{$requisito->id}/solicitud.pdf";
    Storage::disk('local')->put($ruta, 'archivo de prueba');
    $documento = DocumentoRequisito::create([
        'requisito_roadmap_id' => $requisito->id,
        'user_id' => $dueno->id,
        'nombre_original' => 'solicitud.pdf',
        'ruta_archivo' => $ruta,
        'mime_type' => 'application/pdf',
        'tamano_bytes' => 17,
    ]);

    // El agricultor puede recuperar el archivo que organizó en su expediente.
    $this->actingAs($dueno)->get(route('documentos.download', $documento))
        ->assertDownload('solicitud.pdf');

    // Eliminarlo retira el registro y el archivo privado.
    $this->delete(route('documentos.destroy', $documento))->assertRedirect();
    expect(DocumentoRequisito::whereKey($documento->id)->exists())->toBeFalse();
    Storage::disk('local')->assertMissing($ruta);
});

test('valida archivos reales: rechaza vacios, MIME suplantado, ejecutables y exceso de tamano; normaliza nombres largos y path traversal', function () {
    Storage::fake('local');
    [$user, $requisito] = productorConRequisito();
    $urlStore = route('requisitos.documentos.store', $requisito);

    $archivosTmp = [];
    $crearReal = function (string $nombre, string $contenido, string $clientMime) use (&$archivosTmp): UploadedFile {
        $ruta = tempnam(sys_get_temp_dir(), 'agroruta-test-');
        file_put_contents($ruta, $contenido);
        $archivosTmp[] = $ruta;

        return new UploadedFile($ruta, $nombre, $clientMime, null, true);
    };

    try {
        // 1. Archivo vacio (0 bytes) -> rechazado
        $this->actingAs($user)->post($urlStore, [
            'archivo' => $crearReal('vacio.pdf', '', 'application/pdf'),
        ])->assertSessionHasErrors('archivo');

        // 2. Archivo con MIME real (PNG) que no coincide con su extension (.pdf) -> rechazado
        $pngValido = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
        $this->actingAs($user)->post($urlStore, [
            'archivo' => $crearReal('suplantado.pdf', $pngValido, 'application/pdf'),
        ])->assertSessionHasErrors('archivo');

        // 3. Script PHP renombrado a .txt -> rechazado (finfo detecta text/x-php)
        $this->actingAs($user)->post($urlStore, [
            'archivo' => $crearReal('malicioso.txt', "<?php echo 'hack';", 'text/plain'),
        ])->assertSessionHasErrors('archivo');

        // 4. Archivo mayor a 15 MB -> rechazado
        $this->actingAs($user)->post($urlStore, [
            'archivo' => UploadedFile::fake()->create('pesado.pdf', 16000, 'application/pdf'),
        ])->assertSessionHasErrors('archivo');

        expect(DocumentoRequisito::count())->toBe(0);

        // 5. PNG real valido, nombre largo (>260 chars) y path traversal en nombre -> aceptados y sanitizados
        $this->actingAs($user)->post($urlStore, [
            'archivo' => $crearReal('foto campo (piura) #1.png', $pngValido, 'image/png'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $pdfValido = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
        $nombreLargo = str_repeat('a', 260).'.pdf';
        $this->actingAs($user)->post($urlStore, [
            'archivo' => $crearReal($nombreLargo, $pdfValido, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($user)->post($urlStore, [
            'archivo' => $crearReal('../../etc/passwd.pdf', $pdfValido, 'application/pdf'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $docs = DocumentoRequisito::orderBy('id')->get();
        expect($docs)->toHaveCount(3)
            ->and($docs[0]->nombre_original)->toBe('foto campo (piura) #1.png')
            ->and(mb_strlen($docs[1]->nombre_original))->toBeLessThanOrEqual(180)
            ->and($docs[1]->nombre_original)->toEndWith('.pdf')
            ->and($docs[2]->nombre_original)->toBe('passwd.pdf')
            ->and($docs[2]->ruta_archivo)->not->toContain('..');

        // 6. Descarga con cabeceras de seguridad e integridad exacta de bytes
        $descarga = $this->actingAs($user)->get(route('documentos.download', $docs[0]));
        $descarga->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertDownload('foto campo (piura) #1.png');
        expect($descarga->streamedContent())->toBe($pngValido);
    } finally {
        foreach ($archivosTmp as $ruta) {
            @unlink($ruta);
        }
    }
});
