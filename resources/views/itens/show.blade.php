@extends('layouts.app')
@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3>
            Registro nº {{ $item->id }}
            <span class="badge badge-{{ \App\Models\Item::STATUS[$item->status][1] }}">{{ \App\Models\Item::STATUS[$item->status][0] }}</span>
            @if($item->com_divergencia)
                <span class="badge badge-danger">Com divergência</span>
            @endif
        </h3>
        <a href="/itens" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Voltar
        </a>
    </div>
    <div class="card-body">
        <p><strong>Tipo:</strong> {{ $item->tipo === 'entrada' ? 'Entrada externa' : 'Saída' }}</p>
        <p><strong>Origem:</strong> {{ $item->origem_completa }}</p>
        <p><strong>Destino:</strong> {{ $item->destino_completo }}</p>
        @foreach($item->titulos_pessoas as $p => $titulo)
        <div class="border rounded p-2 mb-3">
            <h6 class="font-weight-bold"><i class="fas fa-user mr-1"></i> Pessoa - {{ $titulo }}:</h6>
            <p class="mb-1"><strong>NºUSP:</strong> {{ $item->{"{$p}_codpes"} }}</p>
            <p class="mb-1"><strong>Nome:</strong> {{ $item->{"{$p}_nome"} }}</p>
            <p class="mb-1"><strong>Tipo do Documento:</strong> {{ $item->{"{$p}_tipo_documento"} }}</p>
            <p class="mb-0"><strong>Documento:</strong> {{ $item->{"{$p}_documento"} }}</p>
        </div>
        @endforeach
        <p class="mb-1"><strong>Equipamentos ({{ $item->equipamentos->count() }}):</strong></p>
        <div class="table-responsive mb-3">
            <table class="table table-sm table-bordered mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Patrimônio</th>
                        <th>Número de Série</th>
                        <th>Descrição</th>
                        @if($item->status === 'recebido' && $item->tipo === 'saida')
                            <th>Chegou?</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($item->equipamentos as $equipamento)
                    <tr>
                        <td>{{ $equipamento->patrimonio_formatado ?? 'sem patrimônio' }}</td>
                        <td>{{ $equipamento->numero_serie }}</td>
                        <td>{{ $equipamento->descricao }}</td>
                        @if($item->status === 'recebido' && $item->tipo === 'saida')
                            <td>
                                @if($equipamento->recebido === false)
                                    <span class="badge badge-danger">Não chegou</span>
                                @elseif($equipamento->recebido)
                                    <span class="badge badge-success">Sim</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p><strong>Observação:</strong> {{ $item->observacao }}</p>
        <p class="text-muted small mb-0">
            Cadastrado por {{ $item->usuario?->name ?? 'usuário removido' }}
            em {{ $item->created_at?->format('d/m/Y H:i') }}
            @if($item->updated_by)
                <br>Última edição por {{ $item->editadoPor?->name ?? 'usuário removido' }}
                em {{ $item->updated_at?->format('d/m/Y H:i') }}
            @endif
            @if($item->tipo === 'saida' && $item->status === 'recebido')
                <br>Recebido em {{ $item->destinoPredio?->nome }} por {{ $item->recebidoPor?->name ?? 'usuário removido' }}
                em {{ $item->recebido_em?->format('d/m/Y H:i') }}
            @endif
        </p>
        @if($item->observacao_recebimento)
            <p class="mt-2"><strong>Observação do recebimento:</strong> {{ $item->observacao_recebimento }}</p>
        @endif

        {{-- Fotos existentes --}}
        @if($item->fotos->isNotEmpty())
        <div class="mt-4">
            <h5>Fotos</h5>
            <div class="foto-gallery" id="galeria">
                @foreach($item->fotos as $foto)
                <div class="foto-thumb">
                    <img src="{{ $foto->url }}" loading="lazy"
                        class="foto-thumb-img"
                        data-index="{{ $loop->index }}"
                        style="cursor: pointer;"
                        alt="Foto">
                    @if($item->podeSerEditadoPor(auth()->user()))
                    <form action="/fotos/{{ $foto->id }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="btn btn-danger foto-thumb-remove"
                                onclick="return confirm('Remover foto?')"
                                title="Remover">✕</button>
                    </form>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
        @endif

        <div class="mt-3 d-flex">
            @if($item->podeSerRecebidoPor(auth()->user()))
            <a href="/itens/{{ $item->id }}/receber" class="btn btn-success mr-2">
                <i class="fas fa-check"></i> Confirmar recebimento
            </a>
            @endif
            @if($item->podeSerEditadoPor(auth()->user()))
            <a href="/itens/{{ $item->id }}/edit" class="btn btn-warning mr-2">
                <i class="fas fa-edit"></i> Editar
            </a>
            @endif
            @can('admin')
            <form action="/itens/{{ $item->id }}" method="POST">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger" onclick="return confirm('Tem certeza?')">
                    <i class="fas fa-trash"></i> Apagar
                </button>
            </form>
            @endcan
        </div>
    </div>
</div>

{{-- Lightbox --}}
<div id="lightbox" class="d-none"
     style="position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.85); z-index: 9999;
            display: flex; align-items: center; justify-content: center;">
    <button onclick="fecharLightbox()" class="btn btn-light"
            style="position: absolute; top: 0; right: 0; margin: 1rem;">✕</button>
    <button onclick="navLightbox(-1)" class="btn btn-light"
            style="position: absolute; left: 0; margin-left: 1rem;">‹</button>
    <img id="lightbox-img" src="" style="max-height: 85vh; max-width: 85vw; object-fit: contain;">
    <button onclick="navLightbox(1)" class="btn btn-light"
            style="position: absolute; right: 0; margin-right: 1rem;">›</button>
</div>
@endsection

@section('javascripts_bottom')
  @parent
<script>
document.addEventListener('DOMContentLoaded', function() {
    const fotos = @json($item->fotos->map(fn($f) => $f->url)->values());
    let fotoAtual = 0;

    document.querySelectorAll('.foto-thumb-img').forEach(img => {
        img.addEventListener('click', function() {
            fotoAtual = parseInt(this.dataset.index);
            abrirLightbox(fotoAtual);
        });
    });

    function abrirLightbox(index) {
        document.getElementById('lightbox-img').src = fotos[index];
        document.getElementById('lightbox').classList.remove('d-none');
        document.getElementById('lightbox').style.display = 'flex';
        document.body.style.overflow = 'hidden'; // Evita scroll da página
    }

    function fecharLightbox() {
        document.getElementById('lightbox').classList.add('d-none');
        document.getElementById('lightbox').style.display = 'none';
        document.body.style.overflow = ''; // Restaura scroll
    }

    function navLightbox(dir) {
        fotoAtual = (fotoAtual + dir + fotos.length) % fotos.length;
        document.getElementById('lightbox-img').src = fotos[fotoAtual];
    }

    document.getElementById('lightbox').addEventListener('click', function(e) {
        if (e.target === this) fecharLightbox();
    });

    // Torna as funções globais para os onclick
    window.abrirLightbox = abrirLightbox;
    window.fecharLightbox = fecharLightbox;
    window.navLightbox = navLightbox;
});
</script>
@endsection