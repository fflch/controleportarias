<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

// Chegada, no prédio de destino, das saídas feitas em outro prédio (status em_transito)
class RecebimentoController extends Controller
{
    // lista "A receber": em trânsito para o prédio do funcionário, com busca por
    // nº do registro, patrimônio, nome de quem leva/autorizou ou origem
    public function index(Request $request)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $predio = $request->user()->predio;
        $busca = trim((string) $request->query('busca'));

        $itens = collect();
        if ($predio) {
            $itens = Item::with(['equipamentos', 'origemPredio', 'usuario'])
                ->where('status', 'em_transito')
                ->where('destino_predio_id', $predio->id)
                ->when($busca !== '', function ($q) use ($busca) {
                    $digitos = preg_replace('/\D/', '', $busca);
                    $q->where(function ($q) use ($busca, $digitos) {
                        $q->where('portador_nome', 'like', "%{$busca}%")
                            ->orWhere('autorizador_nome', 'like', "%{$busca}%")
                            ->orWhere('origem', 'like', "%{$busca}%");
                        if ($digitos !== '') {
                            $q->orWhere('id', (int) $digitos)
                                ->orWhere('portador_codpes', (int) $digitos)
                                ->orWhereHas('equipamentos', fn ($e) => $e->where('patrimonio', 'like', "%{$digitos}%"));
                        }
                    });
                })
                ->oldest() // o que está em trânsito há mais tempo primeiro
                ->get();
        }

        return view('recebimentos.index', ['predio' => $predio, 'itens' => $itens, 'busca' => $busca]);
    }

    // conferência dos equipamentos antes de confirmar
    public function create(Request $request, Item $item)
    {
        abort_unless($item->podeSerRecebidoPor($request->user()), 403);

        $item->load(['equipamentos', 'fotos', 'origemPredio', 'destinoPredio', 'usuario']);
        return view('recebimentos.create', ['item' => $item]);
    }

    public function store(Request $request, Item $item)
    {
        abort_unless($item->podeSerRecebidoPor($request->user()), 403);

        // ids dos equipamentos marcados como recebidos; os demais ficam como não recebidos
        $recebidos = collect($request->input('recebidos', []))->map(fn ($id) => (int) $id);
        $divergencia = $item->equipamentos->pluck('id')->diff($recebidos)->isNotEmpty();

        $request->validate([
            'recebidos' => 'nullable|array',
            'observacao_recebimento' => [$divergencia ? 'required' : 'nullable', 'string', 'max:2000'],
        ], [
            'observacao_recebimento.required' => 'Explique na observação o que não chegou.',
        ]);

        DB::transaction(function () use ($request, $item, $recebidos) {
            foreach ($item->equipamentos as $equipamento) {
                $equipamento->update(['recebido' => $recebidos->contains($equipamento->id)]);
            }

            $item->forceFill([
                'status' => 'recebido',
                'recebido_por' => $request->user()->id,
                'recebido_em' => now(),
                'observacao_recebimento' => $request->input('observacao_recebimento'),
            ])->save();
        });

        return redirect('/receber')->with('alert-success', "Recebimento do registro nº {$item->id} confirmado"
            . ($divergencia ? ' com divergência.' : '.'));
    }
}
