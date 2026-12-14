<?php

namespace App\Http\Controllers;

use App\Actions\SalvarFotosItem;
use App\Http\Requests\ItemRequest;
use App\Models\Item;
use App\Models\Predio;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ItemController extends Controller
{
    // filtros da listagem => rótulo
    public const FILTROS = [
        'todos' => 'Todos',
        'enviados' => 'Enviados em trânsito',
        'transito' => 'Todos em trânsito',
    ];

    // filtros que só o admin vê
    public const FILTROS_ADMIN = ['transito'];

    // filtros disponíveis para o usuário logado
    public static function filtros(): array
    {
        return Gate::allows('admin')
            ? self::FILTROS
            : array_diff_key(self::FILTROS, array_flip(self::FILTROS_ADMIN));
    }

    public function index(Request $request)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        // filtro inexistente ou não permitido (ex.: 'transito' sem ser admin) vira 'todos'
        $filtros = self::filtros();
        $filtro = array_key_exists((string) $request->query('filtro'), $filtros) ? $request->query('filtro') : 'todos';

        // período pela data do registro (created_at); data inválida é ignorada e,
        // se o início vier depois do fim, as duas são trocadas
        $inicio = $this->data($request->query('data_inicio'));
        $fim = $this->data($request->query('data_fim'));
        if ($inicio && $fim && $inicio->gt($fim)) {
            [$inicio, $fim] = [$fim, $inicio];
        }

        $itens = Item::with(['equipamentos', 'origemPredio', 'destinoPredio'])
            ->when($inicio, fn ($q) => $q->where('created_at', '>=', $inicio->copy()->startOfDay()))
            ->when($fim, fn ($q) => $q->where('created_at', '<=', $fim->copy()->endOfDay()))
            ->when($filtro === 'enviados', fn ($q) => $q->where('status', 'em_transito')
                ->where('origem_predio_id', $request->user()->predio_id ?? 0))
            ->when($filtro === 'transito', fn ($q) => $q->where('status', 'em_transito'))
            ->orderByDesc('id') // mais recente (maior nº) primeiro
            ->get();

        return view('itens.index', [
            'itens' => $itens,
            'filtro' => $filtro,
            'filtros' => $filtros,
            'dataInicio' => $inicio?->format('Y-m-d'),
            'dataFim' => $fim?->format('Y-m-d'),
        ]);
    }

    // 'AAAA-MM-DD' (campo type="date") ou null se vazio/inválido
    private function data(?string $valor): ?Carbon
    {
        if (! $valor || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return null;
        }

        try {
            $data = Carbon::createFromFormat('!Y-m-d', $valor);
        } catch (\Throwable) {
            return null;
        }

        return $data && $data->format('Y-m-d') === $valor ? $data : null; // rejeita 2026-02-31
    }

    // ?tipo=saida (padrão) ou ?tipo=entrada (entrada externa)
    public function create(Request $request)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        if (! $request->user()->predio) {
            return redirect('/itens')->with('alert-warning', 'Escolha no topo da tela o prédio em que você está antes de registrar.');
        }

        return view('itens.create', [
            'tipo' => $request->query('tipo') === 'entrada' ? 'entrada' : 'saida',
            'predioRegistro' => $request->user()->predio,
            'predios' => Predio::orderBy('nome')->get(),
        ]);
    }

    public function store(ItemRequest $request, SalvarFotosItem $salvarFotos)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $item = DB::transaction(function () use ($request) {
            $item = new Item;
            $item->fill($request->safe()->except(['equipamentos', 'fotos', 'tipo', 'destino_tipo']));
            $item->user_id = $request->user()->id; // fora do $fillable: não vem do formulário
            $item->definirStatus();
            if ($item->tipo === 'entrada') {
                // entrada externa: quem registra é quem recebe
                $item->recebido_por = $request->user()->id;
                $item->recebido_em = now();
            }
            $item->save();

            $item->equipamentos()->createMany($request->validated('equipamentos'));

            return $item;
        });

        $salvarFotos->handle($item, $request->input('fotos', []));

        return redirect('/itens')->with('alert-success', 'Registro salvo com sucesso!');
    }

    public function show(Item $item)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $item->load(['fotos', 'equipamentos', 'usuario', 'editadoPor', 'recebidoPor', 'origemPredio', 'destinoPredio']);
        return view('itens.show', ['item' => $item]);
    }

    public function edit(Request $request, Item $item)
    {
        abort_unless($item->podeSerEditadoPor($request->user()), 403);

        $item->load(['fotos', 'equipamentos', 'origemPredio', 'destinoPredio']);
        return view('itens.edit', [
            'item' => $item,
            'tipo' => $item->tipo,
            'predioRegistro' => Predio::find($item->predio_registro_id),
            'predios' => Predio::orderBy('nome')->get(),
        ]);
    }

    public function update(ItemRequest $request, Item $item, SalvarFotosItem $salvarFotos)
    {
        abort_unless($item->podeSerEditadoPor($request->user()), 403);

        DB::transaction(function () use ($request, $item) {
            $item->fill($request->safe()->except(['equipamentos', 'fotos', 'tipo', 'destino_tipo']));
            $item->updated_by = $request->user()->id;
            $item->definirStatus();
            $item->save();

            // a lista enviada substitui a anterior, mantendo a conferência do
            // recebimento (só o admin edita registro recebido) para o mesmo bem
            $chave = fn ($e) => $e['patrimonio'] ?? mb_strtolower((string) $e['descricao']);
            $conferencia = $item->equipamentos->mapWithKeys(fn ($e) => [$chave($e) => $e->recebido]);
            $item->equipamentos()->delete();
            $item->equipamentos()->createMany(array_map(
                fn ($e) => $e + ['recebido' => $conferencia[$chave($e)] ?? null],
                $request->validated('equipamentos'),
            ));
        });

        $salvarFotos->handle($item, $request->input('fotos', []));

        return redirect("/itens/{$item->id}")->with('alert-success', 'Registro editado com sucesso!');
    }

    public function destroy(Item $item)
    {
        Gate::authorize('admin');

        // fotos uma a uma para disparar Foto::deleted (apaga os arquivos após o commit)
        DB::transaction(function () use ($item) {
            foreach ($item->fotos as $foto) {
                $foto->delete();
            }
            $item->delete();
        });

        return redirect('/itens')->with('alert-success', 'Registro apagado com sucesso!');
    }
}
