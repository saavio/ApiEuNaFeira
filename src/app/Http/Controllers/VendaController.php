<?php

namespace App\Http\Controllers;

use App\Models\Banca;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VendaController extends Controller
{
    /**
     * POST /api/bancas/{banca}/vendas
     * { forma_pagamento, vendida_em?, itens:[{produto_id, quantidade}] }
     * vendida_em é a data/hora colhida no dispositivo (evita problema de fuso).
     */
    public function store(Request $request, Banca $banca): JsonResponse
    {
        abort_if($banca->user_id !== $request->user()->id, 403, 'Banca de outro usuário.');

        $data = $request->validate([
            'forma_pagamento' => ['required', 'string', 'max:30'],
            'vendida_em' => ['nullable', 'date'],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.produto_id' => ['required', 'integer'],
            'itens.*.quantidade' => ['required', 'numeric', 'min:0.001'],
        ]);

        $venda = DB::transaction(function () use ($banca, $data) {
            $total = 0;
            $linhas = [];

            foreach ($data['itens'] as $item) {
                $produto = $banca->produtos()
                    ->whereKey($item['produto_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $produto) {
                    throw ValidationException::withMessages([
                        'itens' => ["Produto {$item['produto_id']} não pertence a esta banca."],
                    ]);
                }
                if ($produto->quantidade < $item['quantidade']) {
                    throw ValidationException::withMessages([
                        'itens' => ["Estoque insuficiente de {$produto->nome}."],
                    ]);
                }

                $subtotal = (float) $produto->preco * (float) $item['quantidade'];
                $total += $subtotal;

                $produto->quantidade = (float) $produto->quantidade - (float) $item['quantidade'];
                $produto->save();

                $linhas[] = [
                    'produto_id' => $produto->id,
                    'nome_produto' => $produto->nome,
                    'unidade' => $produto->unidade,
                    'preco_unitario' => $produto->preco,
                    'quantidade' => $item['quantidade'],
                    'subtotal' => $subtotal,
                ];
            }

            $venda = $banca->vendas()->create([
                'forma_pagamento' => $data['forma_pagamento'],
                'total' => $total,
                'vendida_em' => $data['vendida_em'] ?? now(),
            ]);
            $venda->itens()->createMany($linhas);

            return $venda->load('itens');
        });

        return response()->json($venda, 201);
    }
}
