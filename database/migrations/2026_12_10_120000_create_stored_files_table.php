<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Arquivos enviados (fotos de perfil, documentos das etapas, anexos de mensagens)
 * passam a ficar no banco: o disco do servidor no Render é apagado a cada deploy.
 * Os arquivos que já existirem no disco deste servidor são copiados para o banco.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stored_files', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 20);
            $table->string('path');
            $table->longText('contents'); // base64
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('visibility', 10)->default('private');
            $table->timestamps();
            $table->unique(['disk', 'path']);
        });

        // importa o que ainda estiver no disco (ex.: ambiente local)
        foreach (['local' => storage_path('app/private'), 'public' => storage_path('app/public')] as $disk => $root) {
            if (! is_dir($root)) {
                continue;
            }
            foreach (File::allFiles($root) as $file) {
                $path = str_replace('\\', '/', $file->getRelativePathname());
                if (str_starts_with(basename($path), '.')) {
                    continue; // .gitignore e afins
                }
                $contents = File::get($file->getPathname());
                DB::table('stored_files')->insert([
                    'disk' => $disk,
                    'path' => $path,
                    'contents' => base64_encode($contents),
                    'mime_type' => File::mimeType($file->getPathname()) ?: 'application/octet-stream',
                    'size' => strlen($contents),
                    'visibility' => $disk === 'public' ? 'public' : 'private',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // fotos cujo arquivo já se perdeu (disco do servidor apagado): volta para as iniciais
        $saved = DB::table('stored_files')->where('disk', 'public')->pluck('path')->all();
        DB::table('users')->whereNotNull('photo_path')->whereNotIn('photo_path', $saved)->update(['photo_path' => null]);
    }

    public function down(): void
    {
        Schema::dropIfExists('stored_files');
    }
};
