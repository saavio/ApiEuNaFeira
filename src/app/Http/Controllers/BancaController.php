<?php

namespace App\Http\Controllers;

use App\Models\Banca;
use App\Models\Feira;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BancaController extends Controller
{
    /** GET /api/bancas -> bancas do usuário logado (com a feira relacionada) */
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->bancas()->with('feiraRel')->latest()->get()
        );
    }

    /** POST /api/bancas */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validar($request);
        $data = $this->preencherNomeFeira($data);

        $banca = $request->user()->bancas()->create($data);

        return response()->json($banca->load('feiraRel'), 201);
    }

    /** PUT /api/bancas/{banca} */
    public function update(Request $request, Banca $banca): JsonResponse
    {
        $this->authorizeBanca($request, $banca);

        $data = $this->validar($request, parcial: true);
        $data = $this->preencherNomeFeira($data);

        $banca->update($data);

        return response()->json($banca->load('feiraRel'));
    }

    /** DELETE /api/bancas/{banca} */
    public function destroy(Request $request, Banca $banca): JsonResponse
    {
        $this->authorizeBanca($request, $banca);
        $banca->delete();

        return response()->json(['message' => 'Banca removida.']);
    }

    private function validar(Request $request, bool $parcial = false): array
    {
        $req = $parcial ? 'sometimes' : 'required';

        return $request->validate([
            'nome' => [$req, 'string', 'max:255'],
            'feira_id' => ['nullable', 'integer', 'exists:feiras,id'],
            'feira' => ['nullable', 'string', 'max:255'],
            'horario' => ['nullable', 'string', 'max:255'],
            'categoria' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /** Quando vem feira_id, copia o nome da feira para o campo textual (exibição). */
    private function preencherNomeFeira(array $data): array
    {
        if (! empty($data['feira_id'])) {
            $feira = Feira::find($data['feira_id']);
            if ($feira) {
                $data['feira'] = $feira->nome;
            }
        }
        return $data;
    }

    private function authorizeBanca(Request $request, Banca $banca): void
    {
        abort_if($banca->user_id !== $request->user()->id, 403, 'Banca de outro usuário.');
    }
}
