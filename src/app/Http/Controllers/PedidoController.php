<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PedidoController extends Controller
{
    private const PROXIMO = [
        'pendente' => 'pronto',
        'pronto' => 'entregue',
        'entregue' => null,
    ];

    /** GET /api/pedidos -> pedidos das bancas do feirante logado. */
    public function index(Request $request): JsonResponse
    {
        $bancasIds = $request->user()->bancas()->pluck('id');

        $pedidos = Pedido::whereIn('banca_id', $bancasIds)
            ->with(['itens', 'cliente:id,name', 'banca:id,nome'])
            ->latest()
            ->get()
            ->map(fn (Pedido $p) => $this->serializar($p));

        return response()->json($pedidos);
    }

    /** POST /api/pedidos/{pedido}/avancar -> pendente -> pronto -> entregue. */
    public function avancar(Request $request, Pedido $pedido): JsonResponse
    {
        abort_if(
            ! $request->user()->bancas()->whereKey($pedido->banca_id)->exists(),
            403,
            'Pedido de outra banca.'
        );

        $proximo = self::PROXIMO[$pedido->status] ?? null;
        if ($proximo !== null) {
            $pedido->update(['status' => $proximo]);
        }

        return response()->json($this->serializar($pedido->fresh(['itens', 'cliente:id,name', 'banca:id,nome'])));
    }

    private function serializar(Pedido $p): array
    {
        return [
            'id' => $p->id,
            'status' => $p->status,
            'total' => (float) $p->total,
            'observacao' => $p->observacao,
            'criado' => $p->created_at->format('d/m H:i'),
            'cliente' => $p->cliente->name ?? '',
            'banca' => $p->banca->nome ?? '',
            'itens' => $p->itens->map(fn ($it) => [
                'nome' => $it->nome_produto,
                'quantidade' => (float) $it->quantidade,
                'unidade' => $it->unidade,
            ])->values(),
        ];
    }
}
