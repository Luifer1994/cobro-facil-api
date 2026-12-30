<?php

namespace App\Http\Modules\Clients\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Http\Modules\Clients\Resources\ClientResource;
use App\Support\Result;
use App\Traits\CloudflareR2;
use Illuminate\Http\UploadedFile;

class UpdateClientService extends BaseService
{
    use CloudflareR2;

    private const FIELDS = [
        'document_number', 'phone', 'occupation', 'address', 'neighborhood',
        'reference_name', 'reference_phone', 'latitude', 'longitude', 'location_accuracy', 'is_blocked',
    ];

    public function __construct(private ClientRepository $clientRepository) {}

    public function execute(string $id, array $data): Result
    {
        $uploaded = [];

        try {
            $current = $this->clientRepository->getById($id);
            if (! $current) {
                return Result::failure(error: self::MESSAGE_NOT_FOUND, message: self::MESSAGE_NOT_FOUND_FAILURE, code: 404);
            }

            $payload = array_intersect_key($data, array_flip(self::FIELDS));
            $payload['name'] = trim($data['name']);

            foreach (Client::PHOTOS as $field) {
                $file = $data[$field] ?? null;
                if ($file instanceof UploadedFile) {
                    $upload = $this->uploadOptimizedImageToR2($file, Client::BUCKET_FOLDER, Client::PHOTO_MAX_WIDTH, Client::PHOTO_QUALITY);
                    if (! $upload['success']) {
                        array_map(fn ($url) => $this->deleteFile($url), $uploaded);

                        return Result::failure(error: 'No pudimos subir la foto. Intenta de nuevo.');
                    }
                    $uploaded[] = $payload[$field.'_url'] = $upload['url'];
                } elseif (! empty($data['remove_'.$field])) {
                    $payload[$field.'_url'] = null;
                }
            }

            $client = $this->clientRepository->update($id, $payload);

            foreach (Client::PHOTOS as $field) {
                $before = $current->{$field.'_url'};
                if ($before && $before !== $client->{$field.'_url'}) {
                    $this->deleteFile($before);
                }
            }

            return Result::success(message: self::MESSAGE_UPDATED_SUCCESS, data: (new ClientResource($client))->resolve());
        } catch (\Throwable $th) {
            array_map(fn ($url) => $this->deleteFile($url), $uploaded);

            return Result::failure(error: self::MESSAGE_UPDATED_FAILURE, message: $th->getMessage());
        }
    }
}
