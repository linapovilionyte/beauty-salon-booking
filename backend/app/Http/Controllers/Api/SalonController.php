<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Salon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalonController extends Controller
{
    public function index(Request $request): JsonResponse
{
    $validated = $request->validate([
        'name' => ['sometimes', 'string', 'max:255'],
        'address' => ['sometimes', 'string', 'max:255'],
        'email' => ['sometimes', 'string', 'max:255'],
        'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
    ]);

    $query = Salon::query();

    // Filtering
    if (!empty($validated['name'])) {
        $query->where('name', 'like', '%' . $validated['name'] . '%');
    }

    if (!empty($validated['address'])) {
        $query->where('address', 'like', '%' . $validated['address'] . '%');
    }

    if (!empty($validated['email'])) {
        $query->where('email', 'like', '%' . $validated['email'] . '%');
    }

    // Pagination
    $perPage = $validated['per_page'] ?? 10;

    $salons = $query->orderBy('id')
        ->paginate($perPage)
        ->withQueryString();

    // Hypermedia links
    $salons->getCollection()->transform(function (Salon $salon) {
        $salon->setAttribute('_links', [
            'self' => [
                'href' => url('/api/salons/' . $salon->id),
            ],
            'services' => [
                'href' => url('/api/salons/' . $salon->id . '/services'),
            ],
        ]);

        return $salon;
    });

    return response()->json([
        'data' => $salons->items(),
        'links' => [
            'self' => $salons->url($salons->currentPage()),
            'first' => $salons->url(1),
            'last' => $salons->url($salons->lastPage()),
            'prev' => $salons->previousPageUrl(),
            'next' => $salons->nextPageUrl(),
        ],
        'meta' => [
            'current_page' => $salons->currentPage(),
            'last_page' => $salons->lastPage(),
            'per_page' => $salons->perPage(),
            'total' => $salons->total(),
        ],
    ], 200);
}

    public function store(Request $request): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'You do not have permission to create salons.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $salon = Salon::create($validated);

        return response()->json($salon, 201);
    }

    public function show(Salon $salon): JsonResponse
    {
        return response()->json($salon, 200);
    }

    public function update(Request $request, Salon $salon): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'You do not have permission to update salons.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
        ]);

        $salon->update($validated);

        return response()->json($salon, 200);
    }

    public function destroy(Request $request, Salon $salon): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            return response()->json([
                'message' => 'You do not have permission to delete salons.',
            ], 403);
        }

        $salon->delete();

        return response()->json(null, 204);
    }
}