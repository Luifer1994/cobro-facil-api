<?php

namespace App\Http\Modules\Payments\Services;

use App\Http\Bases\BaseService;
use App\Http\Modules\Loans\Models\Loan;
use App\Http\Modules\Loans\Repositories\LoanRepository;
use App\Http\Modules\Payments\Models\CollectionVisit;
use App\Http\Modules\Payments\Repositories\PaymentRepository;
use App\Http\Modules\Payments\Repositories\VisitNoteRepository;
use App\Support\DeviceTime;
use App\Support\PaymentAllocator;
use App\Support\Result;
use Illuminate\Support\Str;

/** "No pagó": guarda la visita con el motivo y dónde estaba el cobrador. Si el mismo id ya llegó, no la repite. */
class CreateVisitPaymentService extends BaseService
{
    public function __construct(
        private PaymentRepository $paymentRepository,
        private LoanRepository $loanRepository,
        private VisitNoteRepository $visitNoteRepository,
    ) {}

    public function execute(array $data): Result
    {
        try {
            if (! empty($data['id']) && $this->paymentRepository->visitExists($data['id'])) {
                return Result::success(message: 'Esta visita ya estaba guardada.', data: ['id' => $data['id']]);
            }

            $loan = $this->loanRepository->getById($data['loan_id']);
            if (! $loan || $loan->collection_route_id !== app('active_route_id')) {
                return Result::failure(error: 'No encontramos este crédito en la ruta en la que trabajas.', code: 404);
            }
            if ($loan->status !== Loan::STATUS_ACTIVE) {
                return Result::failure(error: "El crédito {$loan->code()} no está activo.", code: 422);
            }

            $latitude = isset($data['latitude']) ? (float) $data['latitude'] : null;
            $longitude = isset($data['longitude']) ? (float) $data['longitude'] : null;

            $visit = $this->paymentRepository->createVisit([
                'id' => $data['id'] ?? (string) Str::uuid7(),
                'loan_id' => $loan->id,
                'client_id' => $loan->client_id,
                'collection_route_id' => $loan->collection_route_id,
                'reason' => $data['reason'],
                'note' => isset($data['note']) ? trim($data['note']) : null,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'distance_meters' => PaymentAllocator::distance($latitude, $longitude, $loan->client->latitude, $loan->client->longitude),
                'visited_by' => auth()->id(),
                'recorded_at' => DeviceTime::accept($data['recorded_at'] ?? null),
            ]);

            if (! empty($data['visit_note_id'])) {
                $this->visitNoteRepository->countUse($data['visit_note_id']);
            }

            return Result::success(message: 'Visita guardada: '.mb_strtolower(CollectionVisit::REASONS[$visit->reason]).'.', data: ['id' => $visit->id]);
        } catch (\Throwable $th) {
            return Result::failure(error: 'No pudimos guardar la visita.', message: $th->getMessage());
        }
    }
}
