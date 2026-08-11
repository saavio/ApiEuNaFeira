<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Proxy do Google Places API (New). A chave fica no servidor
 * (config services.google_maps.key), então o app nunca a expõe e não há CORS.
 */
class PlacesController extends Controller
{
    /** GET /api/lugares/buscar?q=texto -> sugestões de endereço (autocomplete). */
    public function buscar(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json([]);
        }

        $key = config('services.google_maps.key');
        abort_if(empty($key), 500, 'GOOGLE_MAPS_API_KEY não configurada no servidor.');

        $resp = Http::withHeaders(['X-Goog-Api-Key' => $key])
            ->post('https://places.googleapis.com/v1/places:autocomplete', [
                'input' => $q,
                'languageCode' => 'pt-BR',
                'regionCode' => 'BR',
            ]);

        if ($resp->failed()) {
            return response()->json(['erro' => 'Falha na busca'], 502);
        }

        $sugestoes = collect($resp->json('suggestions', []))
            ->map(function ($s) {
                $pred = $s['placePrediction'] ?? null;
                if (! $pred) {
                    return null;
                }
                return [
                    'place_id' => $pred['placeId'] ?? null,
                    'descricao' => $pred['text']['text'] ?? '',
                    'principal' => $pred['structuredFormat']['mainText']['text'] ?? '',
                    'secundario' => $pred['structuredFormat']['secondaryText']['text'] ?? '',
                ];
            })
            ->filter()
            ->values();

        return response()->json($sugestoes);
    }

    /** GET /api/lugares/detalhes?place_id=... -> nome, endereço, lat, lng. */
    public function detalhes(Request $request): JsonResponse
    {
        $placeId = trim((string) $request->query('place_id', ''));
        abort_if($placeId === '', 422, 'place_id obrigatório.');

        $key = config('services.google_maps.key');
        abort_if(empty($key), 500, 'GOOGLE_MAPS_API_KEY não configurada no servidor.');

        $resp = Http::withHeaders([
            'X-Goog-Api-Key' => $key,
            'X-Goog-FieldMask' => 'id,displayName,formattedAddress,location',
        ])->get("https://places.googleapis.com/v1/places/{$placeId}", [
            'languageCode' => 'pt-BR',
        ]);

        if ($resp->failed()) {
            return response()->json(['erro' => 'Falha ao obter detalhes'], 502);
        }

        return response()->json([
            'place_id' => $resp->json('id'),
            'nome' => $resp->json('displayName.text'),
            'endereco' => $resp->json('formattedAddress'),
            'latitude' => $resp->json('location.latitude'),
            'longitude' => $resp->json('location.longitude'),
        ]);
    }
}
