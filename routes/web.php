<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
 * Arquivos públicos (fotos de perfil) guardados no banco: /storage/{caminho}.
 * Os links continuam iguais a antes (asset('storage/...')).
 */
Route::get('storage/{path}', function (string $path) {
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    abort_unless($disk->exists($path), 404);

    return response($disk->get($path), 200, [
        'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*')->name('storage.public');
