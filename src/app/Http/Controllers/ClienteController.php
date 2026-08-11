<?php

namespace App\Http\Controllers;

use App\Models\Banca;
use App\Models\Feira;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\VendaItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Endpoints voltados ao comprador: enxerga feiras/bancas/produtos de todos
 * (leitura), diferente das rotas do feirante que são restritas ao dono.
 */
class ClienteController extends Controller
{
    /** GET /api/cliente/feiras?lat=&lng= -> feiras ordenadas por distância. */
    public function feiras(Request $request): JsonResponse
    {
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $temLoc = is_numeric($lat) && is_numeric($lng);

        $feiras = Feira::withCount('bancas')->get()->map(function (Feira $f) use ($temLoc, $lat, $lng) {
            $dist = null;
            if ($temLoc && $f->latitude !== null && $f->longitude !== null) {
                $dist = $this->distanciaKm((float) $lat, (float) $lng, (float) $f->latitude, (float) $f->longitude);
            }
            return [
                'id' => $f->id,
                'nome' => $f->nome,
                'endereco' => $f->endereco,
                'latitude' => $f->latitude,
                'longitude' => $f->longitude,
                'total_bancas' => $f->bancas_count,
                'distancia_km' => $dist === null ? null : round($dist, 2),
            ];
        });

        // Ordena por distância (sem localização -> por nome).
        if ($temLoc) {
            $feiras = $feiras->sortBy(fn ($f) => $f['distancia_km'] ?? INF)->values();
        } else {
            $feiras = $feiras->sortBy('nome')->values();
        }

        return response()->json($feiras);
    }

    /** GET /api/cliente/feiras/{feira} -> bancas + produtos + destaque da feira. */
    public function feira(Feira $feira): JsonResponse
    {
        // Destaque: produtos mais vendidos considerando TODAS as bancas da feira.
        $topRows = VendaItem::query()
            ->join('vendas', 'vendas.id', '=', 'venda_itens.venda_id')
            ->join('bancas', 'bancas.id', '=', 'vendas.banca_id')
            ->where('bancas.feira_id', $feira->id)
            ->whereNotNull('venda_itens.produto_id')
            ->groupBy('venda_itens.produto_id')
            ->selectRaw('venda_itens.produto_id, SUM(venda_itens.quantidade) as vendido')
            ->orderByDesc('vendido')
            ->limit(8)
            ->get();

        $produtos = Produto::with('banca')
            ->whereIn('id', $topRows->pluck('produto_id'))
            ->get()
            ->keyBy('id');

        $destaque = $topRows->map(function ($r) use ($produtos) {
            $p = $produtos->get($r->produto_id);
            if (! $p) {
                return null;
            }
            return [
                'produto_id' => $p->id,
                'nome' => $p->nome,
                'preco' => (float) $p->preco,
                'unidade' => $p->unidade,
                'banca' => $p->banca->nome ?? '',
                'vendido' => (float) $r->vendido,
            ];
        })->filter()->values();

        $bancas = $feira->bancas()
            ->with(['produtos' => fn ($q) => $q->orderBy('nome'), 'user:id,name'])
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'nome' => $b->nome,
                'categoria' => $b->categoria,
                'horario' => $b->horario,
                'dono' => $b->user->name ?? '',
                'produtos' => $b->produtos->map(fn ($p) => [
                    'id' => $p->id,
                    'nome' => $p->nome,
                    'preco' => (float) $p->preco,
                    'unidade' => $p->unidade,
                    'quantidade' => (float) $p->quantidade,
                ])->values(),
            ]);

        return response()->json([
            'id' => $feira->id,
            'nome' => $feira->nome,
            'endereco' => $feira->endereco,
            'latitude' => $feira->latitude,
            'longitude' => $feira->longitude,
            'destaque' => $destaque,
            'bancas' => $bancas,
        ]);
    }


    /** GET /api/cliente/buscar -> feiras, bancas e produtos, com filtros. */
    public function buscar(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['feiras' => [], 'bancas' => [], 'produtos' => []]);
        }
        $like = "%{$q}%";

        $categoria = $request->query('categoria');
        $disponivel = filter_var($request->query('disponivel'), FILTER_VALIDATE_BOOLEAN);
        $precoMin = is_numeric($request->query('preco_min')) ? (float) $request->query('preco_min') : null;
        $precoMax = is_numeric($request->query('preco_max')) ? (float) $request->query('preco_max') : null;
        $ordenar = $request->query('ordenar'); // preco_asc | preco_desc
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $temLoc = is_numeric($lat) && is_numeric($lng);

        // ---- Produtos ----
        $produtos = Produto::with(['banca.feiraRel:id,nome'])
            ->where('nome', 'like', $like)
            ->when($categoria, fn ($qq) => $qq->where('categoria', $categoria))
            ->when($disponivel, fn ($qq) => $qq->where('quantidade', '>', 0))
            ->when($precoMin !== null, fn ($qq) => $qq->where('preco', '>=', $precoMin))
            ->when($precoMax !== null, fn ($qq) => $qq->where('preco', '<=', $precoMax))
            ->when($ordenar === 'preco_asc', fn ($qq) => $qq->orderBy('preco'))
            ->when($ordenar === 'preco_desc', fn ($qq) => $qq->orderByDesc('preco'))
            ->when(! in_array($ordenar, ['preco_asc', 'preco_desc'], true), fn ($qq) => $qq->orderBy('nome'))
            ->limit(30)->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'nome' => $p->nome,
                'preco' => (float) $p->preco,
                'unidade' => $p->unidade,
                'banca' => $p->banca->nome ?? '',
                'feira_id' => $p->banca->feira_id,
                'feira_nome' => $p->banca->feiraRel->nome ?? ($p->banca->feira ?? ''),
            ]);

        // ---- Bancas ----
        $bancas = Banca::with(['feiraRel:id,nome', 'user:id,name'])
            ->where(fn ($w) => $w->where('nome', 'like', $like)->orWhere('categoria', 'like', $like))
            ->when($categoria, fn ($qq) => $qq->where('categoria', 'like', "%{$categoria}%"))
            ->orderBy('nome')->limit(15)->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'nome' => $b->nome,
                'categoria' => $b->categoria,
                'dono' => $b->user->name ?? '',
                'feira_id' => $b->feira_id,
                'feira_nome' => $b->feiraRel->nome ?? $b->feira,
            ]);

        // ---- Feiras (ordena por distância se houver localização) ----
        $feirasCol = Feira::withCount('bancas')
            ->where(fn ($w) => $w->where('nome', 'like', $like)->orWhere('endereco', 'like', $like))
            ->limit(15)->get()
            ->map(function ($f) use ($temLoc, $lat, $lng) {
                $dist = null;
                if ($temLoc && $f->latitude !== null && $f->longitude !== null) {
                    $dist = round($this->distanciaKm((float) $lat, (float) $lng, (float) $f->latitude, (float) $f->longitude), 2);
                }
                return [
                    'id' => $f->id,
                    'nome' => $f->nome,
                    'endereco' => $f->endereco,
                    'total_bancas' => $f->bancas_count,
                    'distancia_km' => $dist,
                ];
            });
        $feiras = ($temLoc
            ? $feirasCol->sortBy(fn ($f) => $f['distancia_km'] ?? INF)
            : $feirasCol->sortBy('nome'))->values();

        return response()->json([
            'feiras' => $feiras,
            'bancas' => $bancas,
            'produtos' => $produtos,
        ]);
    }

    /** POST /api/cliente/bancas/{banca}/pedidos -> cria um pedido do cliente. */
    public function criarPedido(Request $request, \App\Models\Banca $banca): JsonResponse
    {
        $data = $request->validate([
            'observacao' => ['nullable', 'string', 'max:255'],
            'itens' => ['required', 'array', 'min:1'],
            'itens.*.produto_id' => ['required', 'integer'],
            'itens.*.quantidade' => ['required', 'numeric', 'min:0.001'],
        ]);

        $pedido = DB::transaction(function () use ($request, $banca, $data) {
            $total = 0;
            $linhas = [];
            foreach ($data['itens'] as $item) {
                $produto = $banca->produtos()->whereKey($item['produto_id'])->first();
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
                $linhas[] = [
                    'produto_id' => $produto->id,
                    'nome_produto' => $produto->nome,
                    'unidade' => $produto->unidade,
                    'preco_unitario' => $produto->preco,
                    'quantidade' => $item['quantidade'],
                    'subtotal' => $subtotal,
                ];
            }

            $pedido = Pedido::create([
                'banca_id' => $banca->id,
                'cliente_id' => $request->user()->id,
                'status' => 'pendente',
                'total' => $total,
                'observacao' => $data['observacao'] ?? null,
            ]);
            $pedido->itens()->createMany($linhas);

            return $pedido->load(['itens', 'banca:id,nome']);
        });

        return response()->json($this->serializarPedido($pedido), 201);
    }

    /** GET /api/cliente/pedidos -> pedidos feitos pelo cliente logado. */
    public function meusPedidos(Request $request): JsonResponse
    {
        $pedidos = Pedido::where('cliente_id', $request->user()->id)
            ->with(['itens', 'banca:id,nome'])
            ->latest()
            ->get()
            ->map(fn (Pedido $p) => $this->serializarPedido($p));

        return response()->json($pedidos);
    }

    private function serializarPedido(Pedido $p): array
    {
        return [
            'id' => $p->id,
            'status' => $p->status,
            'total' => (float) $p->total,
            'observacao' => $p->observacao,
            'criado' => $p->created_at->format('d/m H:i'),
            'banca' => $p->banca->nome ?? '',
            'itens' => $p->itens->map(fn ($it) => [
                'nome' => $it->nome_produto,
                'quantidade' => (float) $it->quantidade,
                'unidade' => $it->unidade,
            ])->values(),
        ];
    }

    /** Distância em km (Haversine). */
    private function distanciaKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
