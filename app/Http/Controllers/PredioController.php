<?php

namespace App\Http\Controllers;

use App\Models\Predio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

// Cadastro de prédios (admin) e escolha do prédio pelo funcionário (topo da tela)
class PredioController extends Controller
{
    public function index()
    {
        Gate::authorize('admin');

        $predios = Predio::withCount('usuarios')->orderBy('nome')->get();
        return view('predios.index', ['predios' => $predios]);
    }

    public function store(Request $request)
    {
        Gate::authorize('admin');

        Predio::create($this->validar($request));

        return redirect('/predios')->with('alert-success', 'Prédio cadastrado com sucesso!');
    }

    public function edit(Predio $predio)
    {
        Gate::authorize('admin');

        return view('predios.edit', ['predio' => $predio]);
    }

    public function update(Request $request, Predio $predio)
    {
        Gate::authorize('admin');

        $predio->update($this->validar($request, $predio));

        return redirect('/predios')->with('alert-success', 'Prédio alterado com sucesso!');
    }

    public function destroy(Predio $predio)
    {
        Gate::authorize('admin');

        // o banco também impede (restrictOnDelete em items)
        $total = $predio->itens()->count();
        if ($total > 0) {
            return back()->with('alert-danger', "O prédio " . e($predio->nome) . " aparece em {$total} registro(s) e não pode ser removido.");
        }

        $predio->delete(); // os funcionários que estavam nele ficam sem prédio

        return redirect('/predios')->with('alert-success', 'Prédio removido com sucesso!');
    }

    // funcionário escolhe o prédio em que está (menu no topo da tela)
    public function escolher(Request $request, Predio $predio)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $request->user()->forceFill(['predio_id' => $predio->id])->save();

        return back()->with('alert-success', "Você está no prédio " . e($predio->nome) . ".");
    }

    private function validar(Request $request, ?Predio $predio = null): array
    {
        $request->merge(['nome' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('nome')))]);

        return $request->validate([
            'nome' => ['required', 'string', 'max:255', Rule::unique('predios', 'nome')->ignore($predio)],
        ], [
            'nome.required' => 'Informe o nome do prédio.',
            'nome.unique' => 'Já existe um prédio com esse nome.',
        ]);
    }
}
