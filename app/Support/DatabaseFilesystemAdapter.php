<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\MimeTypeDetection\FinfoMimeTypeDetector;

/**
 * Disco do Laravel que guarda os arquivos no banco de dados (tabela stored_files).
 *
 * Por quê: no Render (plano atual) o disco do servidor é apagado a cada deploy/reinício,
 * então fotos e documentos enviados sumiam. No banco eles ficam junto com o resto dos dados.
 * O conteúdo vai em base64 (texto), que funciona igual no SQLite (local) e no PostgreSQL.
 *
 * Cada disco (local, public) usa o mesmo nome de caminho em linhas separadas (coluna disk).
 */
class DatabaseFilesystemAdapter implements FilesystemAdapter
{
    private const TABLE = 'stored_files';

    public function __construct(private string $disk)
    {
    }

    private function query()
    {
        return DB::table(self::TABLE)->where('disk', $this->disk);
    }

    private function row(string $path): ?object
    {
        return $this->query()->where('path', $path)->first();
    }

    private static function prefix(string $path): string
    {
        $path = trim($path, '/');

        return $path === '' ? '' : $path.'/';
    }

    public function fileExists(string $path): bool
    {
        return $this->query()->where('path', $path)->exists();
    }

    public function directoryExists(string $path): bool
    {
        return $this->query()->where('path', 'like', self::prefix($path).'%')->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $now = now();
        $values = [
            'contents' => base64_encode($contents),
            'mime_type' => (new FinfoMimeTypeDetector)->detectMimeType($path, $contents) ?? 'application/octet-stream',
            'size' => strlen($contents),
            'visibility' => $config->get('visibility', 'private'),
            'updated_at' => $now,
        ];

        if ($this->fileExists($path)) {
            $this->query()->where('path', $path)->update($values);
        } else {
            DB::table(self::TABLE)->insert($values + ['disk' => $this->disk, 'path' => $path, 'created_at' => $now]);
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, (string) stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        $row = $this->row($path);
        if (! $row) {
            throw UnableToReadFile::fromLocation($path, 'Arquivo não encontrado no banco.');
        }

        return (string) base64_decode($row->contents);
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $this->query()->where('path', $path)->delete();
    }

    public function deleteDirectory(string $path): void
    {
        $this->query()->where('path', 'like', self::prefix($path).'%')->delete();
    }

    public function createDirectory(string $path, Config $config): void
    {
        // diretórios não existem de verdade: são só prefixos do caminho
    }

    public function setVisibility(string $path, string $visibility): void
    {
        $this->query()->where('path', $path)->update(['visibility' => $visibility]);
    }

    private function attributes(string $path, string $type): FileAttributes
    {
        $row = $this->row($path);
        if (! $row) {
            throw UnableToRetrieveMetadata::create($path, $type, 'Arquivo não encontrado no banco.');
        }

        return new FileAttributes(
            $path,
            (int) $row->size,
            $row->visibility,
            $row->updated_at ? strtotime($row->updated_at) : null,
            $row->mime_type,
        );
    }

    public function visibility(string $path): FileAttributes
    {
        return $this->attributes($path, FileAttributes::ATTRIBUTE_VISIBILITY);
    }

    public function mimeType(string $path): FileAttributes
    {
        return $this->attributes($path, FileAttributes::ATTRIBUTE_MIME_TYPE);
    }

    public function lastModified(string $path): FileAttributes
    {
        return $this->attributes($path, FileAttributes::ATTRIBUTE_LAST_MODIFIED);
    }

    public function fileSize(string $path): FileAttributes
    {
        return $this->attributes($path, FileAttributes::ATTRIBUTE_FILE_SIZE);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $prefix = self::prefix($path);
        $rows = $this->query()->where('path', 'like', $prefix.'%')
            ->get(['path', 'size', 'visibility', 'updated_at', 'mime_type']);

        foreach ($rows as $row) {
            if (! $deep && str_contains(substr($row->path, strlen($prefix)), '/')) {
                continue;
            }

            yield new FileAttributes(
                $row->path,
                (int) $row->size,
                $row->visibility,
                $row->updated_at ? strtotime($row->updated_at) : null,
                $row->mime_type,
            );
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->copy($source, $destination, $config);
        $this->delete($source);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $this->write($destination, $this->read($source), $config);
    }
}
