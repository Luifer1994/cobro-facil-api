<?php

namespace App\Http\Modules\Clients\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Clients\Models\Client;
use App\Http\Modules\Clients\Repositories\ClientRepository;
use App\Http\Modules\Clients\Resources\ClientResource;
use App\Support\Result;
use App\Traits\CloudflareR2;
use Illuminate\Http\UploadedFile;

/** Registra un cliente. El id lo puede mandar el celular (sin señal): si ya llegó, devuelve ese cliente. */
class CreateClientService extends BaseService
{
    use CloudflareR2;

    private const FIELDS = [
        'document_number', 'phone', 'occupation', 'address', 'neighborhood',
        'reference_name', 'reference_phone', 'latitude', 'longitude', 'location_accuracy',
    ];

    public function __construct(private ClientRepository $clientRepository) {}

    public function execute(array $data): Result
    {
        $uploaded = [];

        try {
            if (! empty($data['id']) && ($existing = $this->clientRepository->getById($data['id']))) {
                return Result::success(message: 'Este cliente ya estaba registrado.', data: (new ClientResource($existing))->resolve());
            }

            $payload = array_intersect_key($data, array_flip(self::FIELDS));
            $payload['name'] = trim($data['name']);
            $payload['is_blocked'] = (bool) ($data['is_blocked'] ?? false);
            $payload['created_by'] = auth()->id();
            if (! empty($data['id'])) {
                $payload['id'] = $data['id'];
            }

            foreach (Client::PHOTOS as $field) {
                $file = $data[$field] ?? null;
                if (! $file instanceof UploadedFile) {
                    continue;
                }

                $upload = $this->uploadOptimizedImageToR2($file, Client::BUCKET_FOLDER, Client::PHOTO_MAX_WIDTH, Client::PHOTO_QUALITY);
                if (! $upload['success']) {
                    array_map(fn ($url) => $this->deleteFile($url), $uploaded);

                    return Result::failure(error: 'No pudimos subir la foto. Intenta de nuevo.');
                }

                $uploaded[] = $payload[$field.'_url'] = $upload['url'];
            }

            $client = $this->clientRepository->create($payload);

            return Result::success(message: self::MESSAGE_CREATED_SUCCESS, data: (new ClientResource($client))->resolve());
        } catch (\Throwable $th) {
            array_map(fn ($url) => $this->deleteFile($url), $uploaded);

            return Result::failure(error: self::MESSAGE_CREATED_FAILURE, message: $th->getMessage());
        }
    }
}
