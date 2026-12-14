<?php

namespace App\Http\Controllers;

use App\Models\Foto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class FotoController extends Controller
{
    // Entrega o arquivo da foto (views: <img src="{{ $foto->url }}">). As fotos ficam
    // em disco privado, então passam por aqui para conferir a permissão; o navegador
    // guarda em cache, sem precisar embutir a imagem em base64 na página.
    public function show(Foto $foto)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $disco = Storage::disk('fotos');
        abort_unless($disco->exists($foto->foto), 404);

        // o Content-Type vem do conteúdo do arquivo (funciona também para PNG salvo como .jpg)
        return $disco->response($foto->foto, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    // Remove uma foto do registro (views: show e edit)
    public function destroy(Request $request, Foto $foto)
    {
        abort_unless($foto->item->podeSerEditadoPor($request->user()), 403);

        // remover foto também é uma edição do registro; o arquivo só é apagado
        // depois que a transação confirmar (Foto::booted)
        DB::transaction(function () use ($request, $foto) {
            $foto->delete();
            $foto->item->forceFill(['updated_by' => $request->user()->id])->save();
        });

        return back()->with('alert-success', 'Foto removida com sucesso!');
    }
}
