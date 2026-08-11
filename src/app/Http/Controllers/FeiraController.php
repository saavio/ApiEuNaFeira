<?php

namespace App\Http\Controllers;

use App\Models\Feira;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeiraController extends Controller
{
    /** GET /api/feiras?q=texto -> lista compartilhada (busca por nome/endereço). */
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $feiras = Feira::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where('nome', 'like', "%{$q}%")
                    ->orWhere('endereco', 'like', "%{$q}%");
            })
            ->orderBy('nome')
            ->limit(50)
            ->get();

        return response()->json($feiras);
    }

    /**
     * POST /api/feiras
     * Cria (ou reaproveita, pelo place_id) uma feira a partir do resultado do mapa.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'place_id' => ['nullable', 'string', 'max:255'],
        ]);

        // Evita duplicar a mesma feira do Google.
        if (! empty($data['place_id'])) {
            $existente = Feira::where('place_id', $data['place_id'])->first();
            if ($existente) {
                return response()->json($existente, 200);
            }
        }

        $feira = Feira::create($data);

        return response()->json($feira, 201);
    }
}
