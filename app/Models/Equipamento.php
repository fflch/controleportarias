<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

// Bem levado num registro (item): com patrimônio USP ou só série/descrição
class Equipamento extends Model
{
    protected $fillable = ['patrimonio', 'numero_serie', 'descricao', 'recebido'];

    protected function casts(): array
    {
        return ['recebido' => 'boolean'];
    }

    protected function patrimonio(): Attribute
    {
        return Attribute::make(
            // só dígitos; se não sobrar nenhum, grava null em vez de ''
            set: fn ($value) => $value ? (preg_replace('/\D/', '', $value) ?: null) : null,
        );
    }

    // 200106863 -> 200.106863 (para exibição)
    protected function patrimonioFormatado(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->patrimonio && strlen($this->patrimonio) > 3
                ? substr($this->patrimonio, 0, 3) . '.' . substr($this->patrimonio, 3)
                : $this->patrimonio,
        );
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
