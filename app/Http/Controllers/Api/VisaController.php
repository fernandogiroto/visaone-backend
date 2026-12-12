<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VisaCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VisaController extends Controller
{
    /** GET /visas?origin=BR&destination=ES */
    public function __invoke(Request $request, VisaCatalog $catalog): JsonResponse
    {
        $data = $request->validate([
            'origin' => ['nullable', Rule::in(array_keys(config('visas.origins')))],
            'destination' => ['nullable', Rule::in(array_keys(config('visas.destinations')))],
        ]);

        $option = fn (array $country, string $code) => ['code' => $code, 'label' => $country['label']];

        return response()->json([
            'verified_at' => config('visas.verified_at'),
            'origins' => collect(config('visas.origins'))->map($option)->values(),
            'destinations' => collect(config('visas.destinations'))->map($option)->values(),
            'visas' => $catalog->forRoute($data['origin'] ?? null, $data['destination'] ?? null),
        ]);
    }
}
