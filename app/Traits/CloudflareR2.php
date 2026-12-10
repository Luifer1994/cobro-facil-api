<?php

namespace App\Traits;

use Aws\Exception\AwsException;
use Aws\S3\S3Client;
use Illuminate\Http\UploadedFile;
use Illuminate\Image\ImageManager;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Subida de archivos a Cloudflare R2 con el SDK de S3 (mismo patrón que Blyfast).
 * Los archivos quedan públicos y se guarda su URL; para borrar basta la URL.
 * Las carpetas siempre van bajo {bucket.folder}/{tenant_id}/: el bucket es compartido.
 */
trait CloudflareR2
{
    protected ?S3Client $s3Client = null;

    protected string $region = 'auto';

    protected function initializeR2Client(): S3Client
    {
        if ($this->s3Client !== null) {
            return $this->s3Client;
        }

        $config = config('app.bucket');

        $this->s3Client = new S3Client([
            'version' => 'latest',
            'region' => $this->region,
            'endpoint' => $config['endpoint'],
            'credentials' => [
                'key' => $config['id_access'],
                'secret' => $config['id_secret'],
            ],
            'use_path_style_endpoint' => true,
        ]);

        return $this->s3Client;
    }

    protected function r2Bucket(): string
    {
        return config('app.bucket.name');
    }

    /** `payment-methods` → `cobro-facil/{tenant_id}/payment-methods` (o `cobro-facil/central/...` fuera de un negocio). */
    protected function r2Folder(string $folder): string
    {
        $root = trim(config('app.bucket.folder'), '/');
        $owner = tenant()?->getTenantKey() ?? 'central';

        return $root.'/'.$owner.'/'.trim($folder, '/');
    }

    /** @return array{success: bool, url: ?string, key: ?string, error: ?string} */
    protected function uploadFileToR2(string $filePath, string $folder = 'images', ?string $customFileName = null): array
    {
        try {
            $client = $this->initializeR2Client();

            // La extensión sale del nombre final: la ruta temporal de una subida (/tmp/phpXXXX) no la trae.
            $extension = pathinfo($customFileName ?: $filePath, PATHINFO_EXTENSION);
            $fileName = $customFileName ?: Str::uuid().'.'.$extension;
            $key = $this->r2Folder($folder).'/'.$fileName;

            $client->putObject([
                'Bucket' => $this->r2Bucket(),
                'Key' => $key,
                'SourceFile' => $filePath,
                'ContentType' => $this->getMimeType($extension),
                'ACL' => 'public-read',
            ]);

            return [
                'success' => true,
                'url' => rtrim(config('app.bucket.public_url'), '/').'/'.ltrim($key, '/'),
                'key' => $key,
                'error' => null,
            ];
        } catch (AwsException $e) {
            Log::error('R2 Upload Error: '.$e->getMessage());

            return ['success' => false, 'url' => null, 'key' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Sube una imagen optimizada a WebP: solo la achica si pasa de $maxWidth (nunca la agranda).
     * Si la optimización falla, sube el archivo tal cual.
     *
     * @return array{success: bool, url: ?string, key: ?string, error: ?string}
     */
    protected function uploadOptimizedImageToR2(UploadedFile $file, string $folder = 'images', int $maxWidth = 1000, int $quality = 70): array
    {
        $tempDir = storage_path('app/temp/optimized');
        if (! file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $fileName = Str::uuid().'.webp';
        $tempPath = $tempDir.'/'.$fileName;

        try {
            $bytes = app(ImageManager::class)
                ->fromUpload($file)
                ->scale(width: $maxWidth)
                ->optimize(quality: $quality)
                ->toBytes();

            file_put_contents($tempPath, $bytes);

            return $this->uploadFileToR2($tempPath, $folder, $fileName);
        } catch (\Throwable $e) {
            Log::warning('Optimization failed, trying raw upload: '.$e->getMessage());

            return $this->uploadFileToR2($file->getRealPath(), $folder, Str::uuid().'.'.$file->getClientOriginalExtension());
        } finally {
            if (file_exists($tempPath)) {
                unlink($tempPath);
            }
        }
    }

    /** @return array{success: bool, error: ?string} */
    protected function deleteFileFromR2(string $key): array
    {
        try {
            $this->initializeR2Client()->deleteObject(['Bucket' => $this->r2Bucket(), 'Key' => $key]);

            return ['success' => true, 'error' => null];
        } catch (AwsException $e) {
            Log::error('R2 Delete Error: '.$e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /** Borra por la URL pública que se guardó en la base. */
    protected function deleteFile(?string $url): array
    {
        if (! $url) {
            return ['success' => true, 'error' => null];
        }

        $baseUrl = rtrim(config('app.bucket.public_url'), '/');

        return $this->deleteFileFromR2(str_replace($baseUrl.'/', '', $url));
    }

    protected function fileExistsInR2(string $key): bool
    {
        try {
            $this->initializeR2Client()->headObject(['Bucket' => $this->r2Bucket(), 'Key' => $key]);

            return true;
        } catch (AwsException) {
            return false;
        }
    }

    protected function getMimeType(string $extension): string
    {
        $mimeTypes = [
            'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
            'gif' => 'image/gif', 'webp' => 'image/webp', 'pdf' => 'application/pdf',
            'mp4' => 'video/mp4', 'webm' => 'video/webm',
        ];

        return $mimeTypes[strtolower($extension)] ?? 'application/octet-stream';
    }
}
