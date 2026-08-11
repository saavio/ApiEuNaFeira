<?php

namespace App\Http\Controllers;

use App\Models\Produto;
use App\Models\Venda;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    /** GET /api/resumo?banca_id=all|{id}&hoje=YYYY-MM-DD */
    public function resumo(Request $request): JsonResponse
    {
        $bancasIds = $this->bancasIds($request);
        $hoje = $request->query('hoje') ?: now()->toDateString();
        $ano = (int) substr($hoje, 0, 4);
        $mes = (int) substr($hoje, 5, 2);

        $vendasHoje = Venda::whereIn('banca_id', $bancasIds)
            ->whereDate('vendida_em', $hoje)->get();

        $vendasMes = Venda::whereIn('banca_id', $bancasIds)
            ->whereYear('vendida_em', $ano)->whereMonth('vendida_em', $mes)->get();

        $ultimas = Venda::whereIn('banca_id', $bancasIds)
            ->with('itens')
            ->orderByDesc('vendida_em')
            ->limit(8)
            ->get()
            ->map(fn (Venda $v) => [
                'id' => $v->id,
                'hora' => optional($v->vendida_em)->format('H:i') ?? $v->created_at->format('H:i'),
                'total' => (float) $v->total,
                'itens' => $v->itens->map(fn ($it) => [
                    'nome' => $it->nome_produto,
                    'quantidade' => (float) $it->quantidade,
                    'unidade' => $it->unidade,
                ])->values(),
            ]);

        $acabando = Produto::whereIn('banca_id', $bancasIds)
            ->whereColumn('quantidade', '<=', 'estoque_minimo')
            ->orderBy('quantidade')
            ->get()
            ->map(fn (Produto $p) => [
                'nome' => $p->nome,
                'quantidade' => (float) $p->quantidade,
                'unidade' => $p->unidade,
                'esgotado' => (float) $p->quantidade <= 0,
            ]);

        return response()->json([
            'vendido_hoje' => (float) $vendasHoje->sum('total'),
            'vendas_hoje' => $vendasHoje->count(),
            'vendido_mes' => (float) $vendasMes->sum('total'),
            'vendas_mes' => $vendasMes->count(),
            'ultimas_vendas' => $ultimas,
            'produtos_acabando' => $acabando,
        ]);
    }

    /** GET /api/relatorio?banca_id=all|{id}&hoje=YYYY-MM-DD */
    public function relatorio(Request $request): JsonResponse
    {
        $bancasIds = $this->bancasIds($request);
        $hoje = $request->query('hoje') ?: now()->toDateString();
        $ref = Carbon::parse($hoje);
        $ano = $ref->year;
        $mes = $ref->month;

        $abrev = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

        // Últimos 7 dias (terminando em "hoje").
        $porDia = [];
        $totalSemana = 0;
        $vendasSemana = 0;
        for ($i = 6; $i >= 0; $i--) {
            $dia = $ref->copy()->subDays($i);
            $vendasDia = Venda::whereIn('banca_id', $bancasIds)
                ->whereDate('vendida_em', $dia->toDateString())->get();
            $totalDia = (float) $vendasDia->sum('total');
            $totalSemana += $totalDia;
            $vendasSemana += $vendasDia->count();
            $porDia[] = [
                'dia' => $abrev[$dia->dayOfWeek],
                'total' => $totalDia,
            ];
        }

        $vendasHoje = Venda::whereIn('banca_id', $bancasIds)
            ->whereDate('vendida_em', $hoje)->count();

        $vendasMes = Venda::whereIn('banca_id', $bancasIds)
            ->whereYear('vendida_em', $ano)->whereMonth('vendida_em', $mes)->get();

        $ticketMedio = $vendasSemana > 0 ? $totalSemana / $vendasSemana : 0;

        return response()->json([
            'total_semana' => $totalSemana,
            'vendas_hoje' => $vendasHoje,
            'ticket_medio' => round($ticketMedio, 2),
            'total_mes' => (float) $vendasMes->sum('total'),
            'vendas_mes' => $vendasMes->count(),
            'por_dia' => $porDia,
        ]);
    }

    /** Ids das bancas consideradas (uma específica ou todas do usuário). */
    private function bancasIds(Request $request): Collection
    {
        $user = $request->user();
        $bancaId = $request->query('banca_id');
        $ids = $user->bancas()->pluck('id');

        if ($bancaId !== null && $bancaId !== 'all' && $bancaId !== '') {
            $id = (int) $bancaId;
            abort_if(! $ids->contains($id), 403, 'Banca de outro usuário.');
            return collect([$id]);
        }
        return $ids;
    }
}
