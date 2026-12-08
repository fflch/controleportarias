<?php

namespace App\Http\Controllers;

use App\Actions\SalvarFotosItem;
use App\Http\Requests\ItemRequest;
use App\Models\Item;
use Illuminate\Support\Facades\Gate;

class ItemController extends Controller
{
    public function index()
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $itens = Item::all();
        return view('itens.index', ['itens' => $itens]);
    }

    public function create()
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        return view('itens.create');
    }

    public function store(ItemRequest $request, SalvarFotosItem $salvarFotos)
    {
        $item = new Item;
        $item->fill($request->validated());
        $item->save();

        $salvarFotos->handle($item, $request->input('fotos', []));

        return redirect('/itens')->with('alert-success', 'Item registrado com sucesso!');
    }

    public function show(Item $item)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $item->load('fotos');
        return view('itens.show', ['item' => $item]);
    }

    public function edit(Item $item)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $item->load('fotos');
        return view('itens.edit', ['item' => $item]);
    }

    public function update(ItemRequest $request, Item $item, SalvarFotosItem $salvarFotos)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $item->fill($request->validated());
        $item->save();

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
