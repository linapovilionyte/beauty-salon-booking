<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Salon;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): JsonResponse
{
    $validated = $request->validate([
        'salon_id' => ['sometimes', 'integer', 'exists:salons,id'],
        'name' => ['sometimes', 'string', 'max:255'],
        'min_price' => ['sometimes', 'numeric', 'min:0'],
        'max_price' => ['sometimes', 'numeric', 'min:0', 'gte:min_price'],
        'min_duration' => ['sometimes', 'integer', 'min:1'],
        'max_duration' => ['sometimes', 'integer', 'min:1', 'gte:min_duration'],
        'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
    ]);

    $query = Service::with('salon');

    // Filtering
    if (!empty($validated['salon_id'])) {
        $query->where('salon_id', $validated['salon_id']);
    }

    if (!empty($validated['name'])) {
        $query->where('name', 'like', '%' . $validated['name'] . '%');
    }

    if (isset($validated['min_price'])) {
        $query->where('price', '>=', $validated['min_price']);
    }

    if (isset($validated['max_price'])) {
        $query->where('price', '<=', $validated['max_price']);
    }

    if (isset($validated['min_duration'])) {
        $query->where('duration_minutes', '>=', $validated['min_duration']);
    }

    if (isset($validated['max_duration'])) {
        $query->where('duration_minutes', '<=', $validated['max_duration']);
    }

    // Pagination
    $perPage = $validated['per_page'] ?? 10;

    $services = $query->orderBy('id')
        ->paginate($perPage)
        ->withQueryString();

    // Hypermedia links
    $services->getCollection()->transform(function (Service $service) {
        $service->setAttribute('_links', [
            'self' => [
                'href' => url('/api/services/' . $service->id),
            ],
            'salon' => [
                'href' => url('/api/salons/' . $service->salon_id),
            ],
        ]);

        return $service;
    });

    return response()->json([
        'data' => $services->items(),
        'links' => [
            'self' => $services->url($services->currentPage()),
            'first' => $services->url(1),
            'last' => $services->url($services->lastPage()),
            'prev' => $services->previousPageUrl(),
            'next' => $services->nextPageUrl(),
        ],
        'meta' => [
            'current_page' => $services->currentPage(),
            'last_page' => $services->lastPage(),
            'per_page' => $services->perPage(),
            'total' => $services->total(),
        ],
    ], 200);
}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'salon_id' => ['required', 'integer', 'exists:salons,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $user = $request->user();

        if (!in_array($user->role, ['admin', 'employee'], true)) {
            return response()->json([
                'message' => 'You do not have permission to create services.',
            ], 403);
        }

        if (
            $user->role === 'employee'
            && (int) $user->salon_id !== (int) $validated['salon_id']
        ) {
            return response()->json([
                'message' => 'You can only create services for your own salon.',
            ], 403);
        }

        $service = Service::create($validated);

        return response()->json($service->load('salon'), 201);
    }

    public function show(Service $service): JsonResponse
    {
        return response()->json($service->load('salon'), 200);
    }

    public function update(Request $request, Service $service): JsonResponse
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'employee'], true)) {
            return response()->json([
                'message' => 'You do not have permission to update services.',
            ], 403);
        }

        if (
            $user->role === 'employee'
            && (int) $user->salon_id !== (int) $service->salon_id
        ) {
            return response()->json([
                'message' => 'You can only update services in your own salon.',
            ], 403);
        }

        $validated = $request->validate([
            'salon_id' => ['sometimes', 'required', 'integer', 'exists:salons,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'duration_minutes' => ['sometimes', 'required', 'integer', 'min:1'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
        ]);

        if (
            $user->role === 'employee'
            && isset($validated['salon_id'])
            && (int) $validated['salon_id'] !== (int) $service->salon_id
        ) {
            return response()->json([
                'message' => 'You cannot move a service to another salon.',
            ], 403);
        }

        $service->update($validated);

        return response()->json($service->load('salon'), 200);
    }

    public function destroy(Request $request, Service $service): JsonResponse
    {
        $user = $request->user();

        if (!in_array($user->role, ['admin', 'employee'], true)) {
            return response()->json([
                'message' => 'You do not have permission to delete services.',
            ], 403);
        }

        if (
            $user->role === 'employee'
            && (int) $user->salon_id !== (int) $service->salon_id
        ) {
            return response()->json([
                'message' => 'You can only delete services in your own salon.',
            ], 403);
        }

        $service->delete();

        return response()->json(null, 204);
    }

    public function bySalon(Request $request, Salon $salon): JsonResponse
{
    $validated = $request->validate([
        'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
    ]);

    $perPage = $validated['per_page'] ?? 10;

    $services = $salon->services()
        ->with('salon')
        ->orderBy('id')
        ->paginate($perPage)
        ->withQueryString();

    $services->getCollection()->transform(function (Service $service) {
        $service->setAttribute('_links', [
            'self' => [
                'href' => url('/api/services/' . $service->id),
            ],
            'salon' => [
                'href' => url('/api/salons/' . $service->salon_id),
            ],
        ]);

        return $service;
    });

    return response()->json([
        'data' => $services->items(),
        'links' => [
            'self' => $services->url($services->currentPage()),
            'first' => $services->url(1),
            'last' => $services->url($services->lastPage()),
            'prev' => $services->previousPageUrl(),
            'next' => $services->nextPageUrl(),
        ],
        'meta' => [
            'current_page' => $services->currentPage(),
            'last_page' => $services->lastPage(),
            'per_page' => $services->perPage(),
            'total' => $services->total(),
        ],
    ], 200);
}
}