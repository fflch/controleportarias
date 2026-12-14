@extends('layouts.app')
@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-6">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="mb-0">Editar Registro</h3>
                <a href="/itens/{{ $item->id }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
            </div>
            <div class="card-body">
                <form method="POST" action="/itens/{{ $item->id }}">
                    @csrf
                    @method('PATCH')
                    @include('itens.partials.card-local', ['item' => $item])
                    @foreach(array_keys(\App\Models\Item::PESSOAS) as $prefixo)
                        @include('itens.partials.card-pessoa', ['prefixo' => $prefixo, 'item' => $item])
                    @endforeach
                    <div class="card mb-3">
                        <div class="card-header font-weight-bold"><i class="fas fa-laptop mr-1"></i> Equipamentos</div>
                        <div class="card-body pb-0">
                            @include('itens.partials.campo-equipamentos', ['equipamentos' => old('equipamentos', $item->equipamentos->map->only(['patrimonio', 'numero_serie', 'descricao'])->all())])
                            <div class="mb-3">
                                <label class="form-label">Observação</label>
                                <textarea class="form-control" name="observacao" id="observacao" rows="3">{{ old('observacao', $item->observacao) }}</textarea>
                            </div>

                            {{-- Upload de novas fotos --}}
                            <div class="mb-3">
                                <label class="form-label">Adicionar fotos</label>
                                <div class="mb-2">
                                    <video id="video" autoplay class="img-thumbnail w-100 mb-2 d-none" style="max-height: 200px;"></video>
                                    <div class="d-flex mb-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary mr-2" onclick="ligarWebcam()">
                                            <i class="fas fa-video"></i> Ligar câmera
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary mr-2" onclick="pararWebcam()">
                                            <i class="fas fa-video-slash"></i> Desligar
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-success" onclick="tirarFoto()" id="btnTirar" disabled>
                                            <i class="fas fa-camera"></i> Tirar foto
                                        </button>
                                    </div>
                                </div>
                                <input type="file" class="form-control mb-2" id="arquivo" accept="image/*" multiple onchange="adicionarArquivos()">
                                <div id="preview-fotos" class="foto-gallery"></div>
                                <div id="fotos-hidden"></div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Salvar
                        </button>
                    </div>
                </form>

                {{-- Fotos existentes --}}
                @if($item->fotos->isNotEmpty())
                <div class="mt-4">
                    <label class="form-label"><strong>Fotos cadastradas</strong></label>
                    <div class="foto-gallery">
                        @foreach($item->fotos as $foto)
                        <div class="foto-thumb">
                            <img src="{{ $foto->url }}" loading="lazy" alt="Foto">
                            <form action="/fotos/{{ $foto->id }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="btn btn-danger foto-thumb-remove"
                                        onclick="return confirm('Remover foto?')"
                                        title="Remover">✕</button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

            </div>
        </div>
    </div>
</div>

@include('itens.partials.modal-busca-pessoa')
@include('itens.partials.fotos-js')
@endsection

@section('javascripts_bottom')
@parent
@include('itens.partials.busca-replicado')
@include('itens.partials.select-setor-js')
@endsection
