@extends('layouts.app')
@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-6">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="mb-0">Receber registro nº {{ $item->id }}</h3>
                <a href="/receber" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Voltar</a>
            </div>
            <div class="card-body">
                <p class="mb-1"><strong>Origem:</strong> {{ $item->origem_completa }}</p>
                <p class="mb-1"><strong>Destino:</strong> {{ $item->destino_completo }}</p>
                @foreach($item->titulos_pessoas as $p => $titulo)
                    <p class="mb-1"><strong>{{ $titulo }}:</strong> {{ $item->{"{$p}_nome"} }}
                        @if($item->{"{$p}_codpes"}) <small class="text-muted">({{ $item->{"{$p}_codpes"} }})</small> @endif
                    </p>
                @endforeach
                <p class="mb-1"><strong>Saída registrada por:</strong> {{ $item->usuario?->name }} em {{ $item->created_at?->format('d/m/Y H:i') }}</p>
                @if($item->observacao)
                    <p class="mb-1"><strong>Observação da saída:</strong> {{ $item->observacao }}</p>
                @endif

                @if($item->fotos->isNotEmpty())
                    <div class="foto-gallery my-2">
                        @foreach($item->fotos as $foto)
                            <div class="foto-thumb"><a href="{{ $foto->url }}" target="_blank"><img src="{{ $foto->url }}" loading="lazy" alt="Foto"></a></div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="/itens/{{ $item->id }}/receber" class="mt-3">
                    @csrf
                    {{-- na volta de um erro de validação, as marcações vêm de old() --}}
                    <input type="hidden" name="conferido" value="1">
                    <h5>Conferência dos equipamentos</h5>
                    <p class="text-muted small">Desmarque o que não chegou.</p>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-light">
                                <tr><th style="width: 90px;">Chegou</th><th>Patrimônio</th><th>Número de Série</th><th>Descrição</th></tr>
                            </thead>
                            <tbody>
                                @foreach($item->equipamentos as $equipamento)
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" class="equipamento-recebido" name="recebidos[]" value="{{ $equipamento->id }}"
                                            @checked(! old('conferido') || in_array($equipamento->id, old('recebidos', [])))>
                                    </td>
                                    <td>{{ $equipamento->patrimonio_formatado ?? 'sem patrimônio' }}</td>
                                    <td>{{ $equipamento->numero_serie }}</td>
                                    <td>{{ $equipamento->descricao }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="observacao_recebimento">
                            Observação <span id="obs-obrigatoria" class="text-danger d-none">(obrigatória: explique o que não chegou)</span>
                        </label>
                        <textarea class="form-control" name="observacao_recebimento" id="observacao_recebimento" rows="3">{{ old('observacao_recebimento') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Confirmar recebimento</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
// com algum equipamento desmarcado, a observação passa a ser obrigatória
document.addEventListener('DOMContentLoaded', function () {
    const caixas = document.querySelectorAll('.equipamento-recebido');
    function atualizar() {
        const faltando = Array.from(caixas).some(c => !c.checked);
        document.getElementById('obs-obrigatoria').classList.toggle('d-none', !faltando);
        document.getElementById('observacao_recebimento').required = faltando;
    }
    caixas.forEach(c => c.addEventListener('change', atualizar));
    atualizar();
});
</script>
@endsection
