@extends('layouts.app')
@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-6">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3>{{ $tipo === 'entrada' ? 'Registrar entrada externa' : 'Registrar saída' }}</h3>
                <a href="/itens" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar
                </a>
            </div>
            <div class="card-body">
                <form method="POST" action="/itens">
                    @csrf
                    @include('itens.partials.card-local', ['item' => null])
                    @foreach(array_keys(\App\Models\Item::PESSOAS) as $prefixo)
                        @include('itens.partials.card-pessoa', ['prefixo' => $prefixo, 'item' => null])
                    @endforeach
                    <div class="card mb-3">
                        <div class="card-header font-weight-bold"><i class="fas fa-laptop mr-1"></i> Equipamentos</div>
                        <div class="card-body pb-0">
                            @include('itens.partials.campo-equipamentos', ['equipamentos' => old('equipamentos', [])])
                            <div class="mb-3">
                                <label class="form-label">Observação</label>
                                <textarea class="form-control" name="observacao" id="observacao" rows="3">{{ old('observacao') }}</textarea>
                            </div>

                            {{-- Upload de fotos --}}
                            <div class="mb-3">
                                <label class="form-label">Fotos</label>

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
