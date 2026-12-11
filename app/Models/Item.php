<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    public const TIPOS_DOCUMENTO = ['CPF', 'RG', 'RNE/CRNM', 'Passaporte', 'CNH'];

    // As duas pessoas do registro: prefixo das colunas/campos => título genérico
    // (listagem). Cada uma tem {prefixo}_codpes, _nome, _tipo_documento e _documento.
    // O título no formulário/exibição depende do tipo: ver titulosPessoas().
    public const PESSOAS = [
        'autorizador' => 'Autorizado por',
        'portador' => 'Entregue ou Retirado por',
    ];

    // títulos dos cards de pessoa conforme o tipo do registro (saída ou entrada externa)
    public static function titulosPessoas(?string $tipo): array
    {
        return $tipo === 'entrada'
            ? ['autorizador' => 'Entrada autorizada por', 'portador' => 'Entregue por']
            : ['autorizador' => 'Saída autorizada por', 'portador' => 'Retirado por'];
    }

    // situação do registro => rótulo e cor (badge do bootstrap)
    public const STATUS = [
        'em_transito' => ['Em trânsito', 'warning'],
        'recebido' => ['Recebido', 'success'],
        'concluido' => ['Saída concluída', 'secondary'],
    ];

    // em trânsito há mais tempo que isso aparece em destaque
    public const HORAS_ALERTA_TRANSITO = 24;

    protected $fillable = [
        'origem_predio_id',
        'origem',
        'destino_predio_id',
        'destino',
        'autorizador_codpes',
        'autorizador_nome',
        'autorizador_tipo_documento',
        'autorizador_documento',
        'portador_codpes',
        'portador_nome',
        'portador_tipo_documento',
        'portador_documento',
        'observacao',
    ];

    protected function casts(): array
    {
        return ['recebido_em' => 'datetime'];
    }

    public function origemPredio()
    {
        return $this->belongsTo(Predio::class, 'origem_predio_id');
    }

    public function destinoPredio()
    {
        return $this->belongsTo(Predio::class, 'destino_predio_id');
    }

    // quem confirmou a chegada no prédio de destino (na entrada externa, quem registrou)
    public function recebidoPor()
    {
        return $this->belongsTo(User::class, 'recebido_por');
    }

    // saida: registrada no prédio de origem (destino em outro prédio ou externo)
    // entrada: vinda de fora, registrada no prédio de destino
    public function getTipoAttribute(): string
    {
        return $this->origem_predio_id ? 'saida' : 'entrada';
    }

    // prédio onde o registro foi feito e cujos funcionários podem editá-lo
    public function getPredioRegistroIdAttribute(): ?int
    {
        return $this->tipo === 'saida' ? $this->origem_predio_id : $this->destino_predio_id;
    }

    // saída para outro prédio já recebida: fica bloqueada (só o admin edita)
    public function getBloqueadoAttribute(): bool
    {
        return $this->tipo === 'saida' && $this->destino_predio_id && $this->status === 'recebido';
    }

    public function getAtrasadoAttribute(): bool
    {
        return $this->status === 'em_transito'
            && $this->created_at?->lt(now()->subHours(self::HORAS_ALERTA_TRANSITO));
    }

    public function getTitulosPessoasAttribute(): array
    {
        return self::titulosPessoas($this->tipo);
    }

    // algum equipamento marcado como não recebido na conferência
    public function getComDivergenciaAttribute(): bool
    {
        return $this->equipamentos->contains(fn ($e) => $e->recebido === false);
    }

    // "Prédio A - Setor X" ou só o texto, quando externo
    public function getOrigemCompletaAttribute(): string
    {
        return $this->localCompleto($this->origemPredio, $this->origem);
    }

    public function getDestinoCompletoAttribute(): string
    {
        return $this->localCompleto($this->destinoPredio, $this->destino);
    }

    private function localCompleto(?Predio $predio, ?string $local): string
    {
        return $predio ? "{$predio->nome} - {$local}" : "{$local} (externo)";
    }

    // status a partir dos locais: entrada externa já chega recebida; saída para
    // outro prédio fica em trânsito até a confirmação; saída externa conclui na hora
    public function definirStatus(): void
    {
        if ($this->tipo === 'entrada') {
            $this->status = 'recebido';
        } elseif (! $this->destino_predio_id) {
            $this->status = 'concluido';
        } elseif ($this->status !== 'recebido') {
            $this->status = 'em_transito';
        }
    }

    public function podeSerEditadoPor(User $user): bool
    {
        if ($user->can('admin')) {
            return true;
        }

        return $user->can('portaria')
            && ! $this->bloqueado
            && $user->predio_id
            && $user->predio_id === $this->predio_registro_id;
    }

    // só o prédio de destino confirma a chegada de uma saída em trânsito
    public function podeSerRecebidoPor(User $user): bool
    {
        return $this->status === 'em_transito'
            && $user->canAny(['admin', 'portaria'])
            && $user->predio_id
            && $user->predio_id === $this->destino_predio_id;
    }

    // usuário que cadastrou o registro (gravado no store, não muda nas edições)
    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // último usuário que editou o registro (null se nunca foi editado)
    public function editadoPor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function fotos()
    {
        return $this->hasMany(Foto::class);
    }

    public function equipamentos()
    {
        return $this->hasMany(Equipamento::class);
    }

    // primeiro equipamento para a listagem: patrimônio formatado ou, sem ele, a descrição.
    // usa a coleção já carregada (with('equipamentos')), sem nova consulta
    protected function resumoEquipamentos(): Attribute
    {
        return Attribute::make(
            get: function () {
                $primeiro = $this->equipamentos->first();

                return $primeiro?->patrimonio_formatado ?? $primeiro?->descricao;
            },
        );
    }
}
