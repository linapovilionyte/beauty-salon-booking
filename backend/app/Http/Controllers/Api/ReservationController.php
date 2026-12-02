<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Salon;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // Validate query parameters
        $validated = $request->validate([
            'service_id' => ['sometimes', 'integer', 'exists:services,id'],
            'status' => ['sometimes', 'in:pending,confirmed,cancelled,completed'],
            'client_name' => ['sometimes', 'string', 'max:255'],
            'client_email' => ['sometimes', 'email', 'max:255'],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Reservation::with('service.salon');

        $user = $request->user();

        if ($user->role === 'client') {
            $query->where('user_id', $user->id);
        } elseif ($user->role === 'employee') {
            $query->whereHas('service', function ($serviceQuery) use ($user) {
                $serviceQuery->where('salon_id', $user->salon_id);
            });
        } elseif ($user->role !== 'admin') {
            return response()->json([
                'message' => 'You do not have permission to view reservations.',
            ], 403);
        }

        // Filtering
        if (!empty($validated['service_id'])) {
            $query->where('service_id', $validated['service_id']);
        }

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['client_name'])) {
            $query->where(
                'client_name',
                'like',
                '%' . $validated['client_name'] . '%'
            );
        }

        if (!empty($validated['client_email'])) {
            $query->where(
                'client_email',
                'like',
                '%' . $validated['client_email'] . '%'
            );
        }

        if (!empty($validated['date_from'])) {
            $query->whereDate(
                'reservation_datetime',
                '>=',
                $validated['date_from']
            );
        }

        if (!empty($validated['date_to'])) {
            $query->whereDate(
                'reservation_datetime',
                '<=',
                $validated['date_to']
            );
        }

        // Pagination
        $perPage = $validated['per_page'] ?? 10;

        $reservations = $query
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        // Hypermedia links
        $reservations->getCollection()->transform(
            function (Reservation $reservation) {
                $reservation->setAttribute('_links', [
                    'self' => [
                        'href' => url(
                            '/api/reservations/' . $reservation->id
                        ),
                    ],
                    'service' => [
                        'href' => url(
                            '/api/services/' . $reservation->service_id
                        ),
                    ],
                    'salon' => [
                        'href' => url(
                            '/api/salons/' . $reservation->service->salon_id
                        ),
                    ],
                ]);

                return $reservation;
            }
        );

        return response()->json([
            'data' => $reservations->items(),
            'links' => [
                'self' => $reservations->url(
                    $reservations->currentPage()
                ),
                'first' => $reservations->url(1),
                'last' => $reservations->url(
                    $reservations->lastPage()
                ),
                'prev' => $reservations->previousPageUrl(),
                'next' => $reservations->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $reservations->currentPage(),
                'last_page' => $reservations->lastPage(),
                'per_page' => $reservations->perPage(),
                'total' => $reservations->total(),
            ],
        ], 200);
    }

    public function bySalonAndService(
        Request $request,
        Salon $salon,
        Service $service
    ): JsonResponse {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'employee', 'client'], true)) {
            return response()->json([
                'messagge' => 'You do not have permission to view reservations.',
            ], 403);
        }

        if (
            $user->role === 'employee' &&
            (int) $salon->id !== (int) $user->salon_id
        ) {
            return response()->json([
                'message' => 'You do not have permission to view reservations for this salon.',
            ], 403);
        }

        // Ensure that the service belongs to the specified salon.
        $service = $salon->services()
            ->whereKey($service->id)
            ->firstOrFail();

        $query = $service->reservations()
            ->with('service.salon');

        // Clients can only see their own reservations.
        if ($user->role === 'client') {
            $query->where('user_id', $user->id);
        }

        $reservations = $query
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        // Add hypermedia links to each reservation.
        $reservations->getCollection()->transform(
            function (Reservation $reservation) {
                $reservation->setAttribute('_links', [
                    'self' => [
                        'href' => url('/api/reservations/' . $reservation->id),
                    ],
                    'service' => [
                        'href' => url('/api/services/' . $reservation->service_id),
                    ],
                    'salon' => [
                        'href' => url('/api/salons/' . $reservation->service->salon_id),
                    ],
                ]);

                 return $reservation;
            }
        );

        return response()->json([
            'data' => $reservations->items(),
            'links' => [
                'self' => $reservations->url($reservations->currentPage()),
                'first' => $reservations->url(1),
                'last' => $reservations->url($reservations->lastPage()),
                'prev' => $reservations->previousPageUrl(),
                'next' => $reservations->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $reservations->currentPage(),
                'last_page' => $reservations->lastPage(),
                'per_page' => $reservations->perPage(),
                'total' => $reservations->total(),
            ],
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'employee', 'client'], true)) {
            return response()->json([
                'message' => 'You do not have permission to create reservations.',
            ], 403);
        }

        $validated = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'client_name' => ['required', 'string', 'max:255'],
            'client_email' => ['required', 'email', 'max:255'],
            'client_phone' => ['nullable', 'string', 'max:30'],
            'reservation_datetime' => ['required', 'date', 'after:now'],
            'status' => ['sometimes', 'in:pending,confirmed,cancelled,completed'],
            'notes' => ['nullable', 'string'],
        ]);

        $service = Service::findOrFail($validated['service_id']);

        if (
            $user->role === 'employee' &&
            (int) $service->salon_id !== (int) $user->salon_id
        ) {
            return response()->json([
                'message' => 'You can only create reservations for your own salon.',
            ], 403);
        }

        if ($user->role === 'client') {
            $validated['client_name'] = $user->name;
            $validated['client_email'] = $user->email;
            $validated['status'] = 'pending';
            $userId = $user->id;
        } else {
            $userId = null;
        }

        $validated['user_id'] = $userId;

        $reservation = Reservation::create($validated);

        return response()->json(
            $reservation->load('service.salon'),
            201
        );
    }

    public function show(Reservation $reservation): JsonResponse
    {
        $user = auth('api')->user();

        if ($user-> role === 'client' && $reservation->user_id !== $user->id) {
            return response()->json([
                'message' => 'You do not have permission to view this reservation.',
            ], 403);
        }

        if ($user->role === 'employee') {
            $reservation->load('service');

            if ($reservation->service->salon_id !== $user->salon_id) {
                return response()->json([
                    'message' => 'You do not have permission to view this reservation.'
                ], 403);
            }
        }

        if (!in_array($user->role, ['admin', 'employee', 'client'], true)) {
            return response()->json([
                'message' => 'You do not have permission to view this reservation.',
            ], 403);
        }

        return response()->json(
            $reservation->load('service.salon'),
            200
        );
    }

    public function update(
        Request $request,
        Reservation $reservation
    ): JsonResponse {
        $user = $request->user();

        if ($user->role === 'client') {
            if ((int) $reservation->user_id !== (int) $user->id) {
                return response()->json([
                    'message' => 'You so not have permission to update this reservation.',
                ], 403);
            }

            $validated = $request->validate([
                'reservation_datetime' => ['sometimes', 'required', 'date', 'after:now'],
                'client_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
                'notes' => ['sometimes', 'nullable', 'string'],
            ]);
        } elseif ($user->role === 'employee') {
            $reservation->load('service');

            if ((int) $reservation->service->salon_id !== (int) $user->salon_id) {
                return response()->json([
                    'message' => 'You do not have permission to update this reservation.',
                ], 403);
            }

            $validated = $request->validate([
                'reservation_datetime' => ['sometimes', 'required', 'date', 'after:now'],
                'status' => ['sometimes', 'required', 'in:pending,confirmed,cancelled,completed'],
                'notes' => ['sometimes', 'nullable', 'string'],
            ]);
        } elseif ($user->role === 'admin') {
            $validated = $request->validate([
                'service_id' => ['sometimes', 'required', 'integer', 'exists:services,id'],
                'client_name' => ['sometimes', 'required', 'string', 'max:255'],
                'client_email' => ['sometimes', 'required', 'email', 'max:255'],
                'client_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
                'reservation_datetime' => ['sometimes', 'required', 'date', 'after:now'],
                'status' => ['sometimes', 'required', 'in:pending,confirmed,cancelled,completed'],
                'notes' => ['sometimes', 'nullable', 'string'],
            ]);
        } else {
            return response()->json([
                'message' => 'You do not have permission to update reservations.',
            ], 403);
        }

        $reservation->update($validated);

        return response()->json(
            $reservation->load('service.salon'),
            200
        );
    }

    public function destroy(Reservation $reservation): JsonResponse
    {
        $user = auth('api')->user();

        if (
            $user->role === 'client' &&
            (int) $reservation->user_id !== (int) $user->id
        ) {
            return response()->json([
                'message' => 'you do not have permission to delete this reservation.',
            ], 403);
        }

        if ($user->role === 'employee') {
            $reservation->load('service');

            if (
                (int) $reservation->service->salon_id !==
                (int) $user->salon_id
            ) {
                return response()->json([
                    'message' => 'You do not have permission to delete this reservation.',
                ], 403);
            }
        }

        if (!in_array($user->role, ['admin', 'employee', 'client'], true)) {
            return response()->json([
                'message' => 'You do not have permission to delete reservations.',
            ], 403);
        }

        $reservation->delete();

        return response()->json(null, 204);
    }
}