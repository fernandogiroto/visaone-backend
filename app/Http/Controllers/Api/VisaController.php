<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VisaCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class VisaController extends Controller
{
    /** GET /visas?origin=BR&destination=ES (brief=1: só o que o formulário usa, sem documentos e fontes) */
    public function __invoke(Request $request, VisaCatalog $catalog): JsonResponse
    {
        $data = $request->validate([
            'origin' => ['nullable', Rule::in(array_keys(config('visas.origins')))],
            'destination' => ['nullable', Rule::in(array_keys(config('visas.destinations')))],
            'brief' => ['nullable', 'boolean'],
        ]);

        $visas = $catalog->forRoute($data['origin'] ?? null, $data['destination'] ?? null);
        if ($data['brief'] ?? false) {
            $visas = array_map(fn (array $visa) => Arr::only($visa, ['key', 'label', 'origin', 'destination', 'status']), $visas);
        }

        $option = fn (array $country, string $code) => ['code' => $code, 'label' => $country['label']];

        return response()->json([
            'verified_at' => config('visas.verified_at'),
            'origins' => collect(config('visas.origins'))->map($option)->values(),
            'destinations' => collect(config('visas.destinations'))->map($option)->values(),
            'visas' => $visas,
        ]);
    }
}
