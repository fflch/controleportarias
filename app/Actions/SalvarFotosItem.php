<?php

namespace App\Actions;

use App\Models\Foto;
use App\Models\Item;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Grava as fotos (data URLs base64 vindas do formulário) no disco 'fotos' e as associa ao item
class SalvarFotosItem
{
    public function handle(Item $item, array $fotosBase64): void
    {
        foreach ($fotosBase64 as $fotoBase64) {
            if (empty($fotoBase64)) continue;

            if (strpos($fotoBase64, 'base64,') !== false) {
                $fotoBase64 = base64_decode(explode('base64,', $fotoBase64)[1]);
            }

            // confirma que os bytes decodificados são realmente uma imagem válida
            if (@getimagesizefromstring($fotoBase64) === false) {
                continue;
            }

            $nomeArquivo = Str::uuid() . '.jpg';
            Storage::disk('fotos')->put($nomeArquivo, $fotoBase64);

            Foto::create([
                'item_id' => $item->id,
                'foto' => $nomeArquivo,
            ]);
        }
    }
}
