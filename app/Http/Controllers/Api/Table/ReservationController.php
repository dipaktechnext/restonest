<?php

namespace App\Http\Controllers\Api\Table;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Table\StoreTableReservationRequest;
use App\Http\Requests\Api\Table\UpdateTableReservationRequest;
use App\Http\Resources\Api\Table\TableReservationResource;
use App\Services\Api\Table\TableReservationService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReservationController extends Controller
{
    use ApiResponse;

    public function index(Request $request, TableReservationService $reservations): JsonResponse
    {
        $data = TableReservationResource::collection($reservations->list())->resolve($request);

        return $this->successResponse($data);
    }

    public function store(
        StoreTableReservationRequest $request,
        TableReservationService $reservations,
    ): JsonResponse {
        $reservation = $reservations->create($request->validated());
        $data = (new TableReservationResource($reservation))->resolve($request);

        return $this->successResponse($data, Response::HTTP_CREATED);
    }

    public function show(
        Request $request,
        string $reservation,
        TableReservationService $reservations,
    ): JsonResponse {
        $model = $reservations->find($reservation);

        if (! $model) {
            return $this->errorResponse('Reservation not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new TableReservationResource($model))->resolve($request));
    }

    public function update(
        UpdateTableReservationRequest $request,
        string $reservation,
        TableReservationService $reservations,
    ): JsonResponse {
        $model = $reservations->update($reservation, $request->validated());

        if (! $model) {
            return $this->errorResponse('Reservation not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new TableReservationResource($model))->resolve($request));
    }

    public function destroy(
        string $reservation,
        TableReservationService $reservations,
    ): Response|JsonResponse {
        if (! $reservations->delete($reservation)) {
            return $this->errorResponse('Reservation not found.', Response::HTTP_NOT_FOUND);
        }

        return response()->noContent();
    }
}
