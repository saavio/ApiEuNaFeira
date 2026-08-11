<?php

namespace App\Http\Controllers;

use App\Models\Banca;
use App\Models\Produto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProdutoController extends Controller
{
    /** GET /api/bancas/{banca}/produtos */
    public function index(Request $request, Banca $banca): JsonResponse
    {
        $this->authorizeBanca($request, $banca);

        return response()->json($banca->produtos()->orderBy('nome')->get());
    }

    /** POST /api/bancas/{banca}/produtos */
    public function store(Request $request, Banca $banca): JsonResponse
    {
        $this->authorizeBanca($request, $banca);

        $data = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'categoria' => ['required', 'string', 'max:255'],
            'preco' => ['required', 'numeric', 'min:0'],
            'unidade' => ['required', 'string', 'max:20'],
            'quantidade' => ['required', 'numeric', 'min:0'],
            'estoque_minimo' => ['nullable', 'numeric', 'min:0'],
        ]);

        $produto = $banca->produtos()->create($data);

        return response()->json($produto, 201);
    }

    /** PUT /api/produtos/{produto} */
    public function update(Request $request, Produto $produto): JsonResponse
    {
        $this->authorizeProduto($request, $produto);

        $data = $request->validate([
            'nome' => ['sometimes', 'required', 'string', 'max:255'],
            'categoria' => ['sometimes', 'required', 'string', 'max:255'],
            'preco' => ['sometimes', 'required', 'numeric', 'min:0'],
            'unidade' => ['sometimes', 'required', 'string', 'max:20'],
            'quantidade' => ['sometimes', 'required', 'numeric', 'min:0'],
            'estoque_minimo' => ['nullable', 'numeric', 'min:0'],
        ]);

        $produto->update($data);

        return response()->json($produto);
    }

    /** PATCH /api/produtos/{produto}/quantidade  body: { delta: 1 | -0.5 } */
    public function ajustarQuantidade(Request $request, Produto $produto): JsonResponse
    {
        $this->authorizeProduto($request, $produto);

        $data = $request->validate([
            'delta' => ['required', 'numeric'],
        ]);

        $produto->quantidade = max(0, $produto->quantidade + $data['delta']);
        $produto->save();

        return response()->json($produto);
    }

    /** DELETE /api/produtos/{produto} */
    public function destroy(Request $request, Produto $produto): JsonResponse
    {
        $this->authorizeProduto($request, $produto);
        $produto->delete();

        return response()->json(['message' => 'Produto removido.']);
    }

    private function authorizeBanca(Request $request, Banca $banca): void
    {
        abort_if($banca->user_id !== $request->user()->id, 403, 'Banca de outro usuário.');
    }

    private function authorizeProduto(Request $request, Produto $produto): void
    {
        abort_if($produto->banca->user_id !== $request->user()->id, 403, 'Produto de outro usuário.');
    }
}
