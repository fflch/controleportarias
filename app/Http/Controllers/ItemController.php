<?php

namespace App\Http\Controllers;

use App\Actions\SalvarFotosItem;
use App\Http\Requests\ItemRequest;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ItemController extends Controller
{
    public function index()
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $itens = Item::with('equipamentos')->get();
        return view('itens.index', ['itens' => $itens]);
    }

    public function create()
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        return view('itens.create');
    }

    public function store(ItemRequest $request, SalvarFotosItem $salvarFotos)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $item = DB::transaction(function () use ($request) {
            $item = new Item;
            $item->fill($request->safe()->except(['equipamentos', 'fotos']));
            $item->user_id = $request->user()->id; // fora do $fillable: não vem do formulário
            $item->save();

            $item->equipamentos()->createMany($request->validated('equipamentos'));

            return $item;
        });

        $salvarFotos->handle($item, $request->input('fotos', []));

        return redirect('/itens')->with('alert-success', 'Item registrado com sucesso!');
    }

    public function show(Item $item)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $item->load(['fotos', 'equipamentos', 'usuario', 'editadoPor']);
        return view('itens.show', ['item' => $item]);
    }

    public function edit(Item $item)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $item->load(['fotos', 'equipamentos']);
        return view('itens.edit', ['item' => $item]);
    }

    public function update(ItemRequest $request, Item $item, SalvarFotosItem $salvarFotos)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        DB::transaction(function () use ($request, $item) {
            $item->fill($request->safe()->except(['equipamentos', 'fotos']));
            $item->updated_by = $request->user()->id;
            $item->save();

            // a lista enviada substitui a anterior
            $item->equipamentos()->delete();
            $item->equipamentos()->createMany($request->validated('equipamentos'));
        });

        $salvarFotos->handle($item, $request->input('fotos', []));

        return redirect("/itens/{$item->id}")->with('alert-success', 'Registro editado com sucesso!');
    }

    public function destroy(Item $item)
    {
        Gate::authorize('admin');

        foreach ($item->fotos as $foto) {
            $foto->delete();
        }
        $item->delete();

        return redirect('/itens')->with('alert-success', 'Registro apagado com sucesso!');
    }
}
