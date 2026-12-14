<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Foto extends Model
{
    protected $fillable = ['item_id', 'foto'];

    protected static function booted()
    {
        // Apaga o arquivo só depois que a remoção no banco for confirmada: se o
        // DELETE (ou a transação em volta dele) falhar, o arquivo continua no disco.
        // Fora de transação, afterCommit executa na hora.
        static::deleted(function (Foto $foto) {
            DB::afterCommit(fn () => Storage::disk('fotos')->delete($foto->foto));
        });
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    // endereço da imagem (FotoController::show)
    public function getUrlAttribute(): string
    {
        return "/fotos/{$this->id}";
    }
}
