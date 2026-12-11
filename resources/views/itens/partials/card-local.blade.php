{{-- Card "Local" do cadastro/edição.
     Parâmetros: $tipo ('saida' ou 'entrada'), $predioRegistro (prédio onde o registro é feito,
     fixo), $predios (todos, para o destino interno), $item (null no cadastro).
     saida:   origem = prédio do registro + setor; destino = outro prédio + setor, ou externo
     entrada: origem = local externo (texto); destino = prédio do registro + setor --}}
@php
    $destinoTipo = old('destino_tipo', $item ? ($item->destino_predio_id ? 'interno' : 'externo') : 'interno');
    $destinoPredioId = (int) old('destino_predio_id', $item?->destino_predio_id);
@endphp
<input type="hidden" name="tipo" value="{{ $tipo }}">
<div class="card mb-3">
    <div class="card-header font-weight-bold">
        <i class="fas fa-map-marker-alt mr-1"></i>
        Local - {{ $tipo === 'entrada' ? 'Entrada externa' : 'Saída' }}
    </div>
    <div class="card-body pb-0">
        {{-- Origem --}}
        <h6 class="font-weight-bold">Origem</h6>
        @if($tipo === 'entrada')
            <input type="hidden" name="destino_tipo" value="interno">
            <div class="mb-3">
                <label class="form-label" for="origem">Local externo de origem</label>
                <input type="text" class="form-control" name="origem" id="origem" maxlength="255"
                    value="{{ old('origem', $item?->origem) }}" placeholder="Ex.: Assistência técnica X">
            </div>
        @else
            <div class="mb-2">
                <label class="form-label">Prédio</label>
                <input type="text" class="form-control" value="{{ $predioRegistro?->nome }}" disabled>
            </div>
            @include('itens.partials.campo-setor', ['campo' => 'origem', 'label' => 'Setor/sala de origem', 'valor' => old('origem', $item?->origem)])
        @endif

        <hr>

        {{-- Destino --}}
        <h6 class="font-weight-bold">Destino</h6>
        @if($tipo === 'entrada')
            <div class="mb-2">
                <label class="form-label">Prédio</label>
                <input type="text" class="form-control" value="{{ $predioRegistro?->nome }}" disabled>
            </div>
        @else
            <div class="mb-2">
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" class="custom-control-input" id="destino_tipo_interno" name="destino_tipo" value="interno" @checked($destinoTipo === 'interno')>
                    <label class="custom-control-label" for="destino_tipo_interno">Outro prédio</label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" class="custom-control-input" id="destino_tipo_externo" name="destino_tipo" value="externo" @checked($destinoTipo === 'externo')>
                    <label class="custom-control-label" for="destino_tipo_externo">Local externo</label>
                </div>
            </div>
            <div class="mb-2" id="grupo-destino-predio">
                <label class="form-label" for="destino_predio_id">Prédio</label>
                <select class="form-control" name="destino_predio_id" id="destino_predio_id">
                    <option value="">Selecione o prédio</option>
                    @foreach($predios as $predio)
                        @continue($predio->id === $predioRegistro?->id)
                        <option value="{{ $predio->id }}" @selected($predio->id === $destinoPredioId)>{{ $predio->nome }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        {{-- Setor/sala (Select2 com os setores) só para destino em outro prédio;
             destino externo é texto livre. Os dois têm name="destino": o que fica
             escondido é desabilitado e não é enviado. --}}
        <div id="grupo-destino-setor">
            @include('itens.partials.campo-setor', ['campo' => 'destino', 'label' => 'Setor/sala de destino', 'valor' => $destinoTipo === 'interno' ? old('destino', $item?->destino) : null])
        </div>
        @if($tipo === 'saida')
            <div class="mb-3" id="grupo-destino-externo">
                <label class="form-label" for="destino_externo">Local externo de destino</label>
                <input type="text" class="form-control" name="destino" id="destino_externo" maxlength="255"
                    value="{{ $destinoTipo === 'externo' ? old('destino', $item?->destino) : '' }}" placeholder="Ex.: Assistência técnica X">
            </div>
        @endif
    </div>
</div>
@if($tipo === 'saida')
<script>
// destino externo: esconde prédio e setor (Select2) e mostra o campo de texto
document.addEventListener('DOMContentLoaded', function () {
    const predio = document.getElementById('grupo-destino-predio');
    const setor = document.getElementById('grupo-destino-setor');
    const externo = document.getElementById('grupo-destino-externo');
    function atualizar() {
        const ehExterno = document.getElementById('destino_tipo_externo').checked;
        predio.classList.toggle('d-none', ehExterno);
        setor.classList.toggle('d-none', ehExterno);
        externo.classList.toggle('d-none', !ehExterno);
        document.getElementById('destino').disabled = ehExterno;
        document.getElementById('destino_externo').disabled = !ehExterno;
    }
    document.querySelectorAll('input[name="destino_tipo"]').forEach(r => r.addEventListener('change', atualizar));
    atualizar();
});
</script>
@endif
