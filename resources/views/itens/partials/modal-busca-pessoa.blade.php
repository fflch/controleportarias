{{-- Janela de busca de pessoa no replicado (pelo NºUSP ou pelo nome) --}}
{{-- Aberta pelo botão "Buscar pessoa" de cada card de pessoa (itens/partials/card-pessoa); o comportamento fica em itens/partials/busca-replicado --}}
{{-- Fica fora do <form>: o campo de busca não deve ser enviado nem o Enter submeter o formulário --}}
<div class="modal fade" id="modal-busca-pessoa" tabindex="-1" role="dialog" aria-labelledby="modal-busca-pessoa-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modal-busca-pessoa-titulo">Buscar pessoa</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="busca-pessoa-termo">NºUSP ou Nome</label>
                <div class="input-group mb-2">
                    <input type="text" class="form-control" id="busca-pessoa-termo" autocomplete="off">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-primary" id="busca-pessoa-btn">
                            <i class="fas fa-search"></i> Buscar
                        </button>
                    </div>
                </div>
                <small class="form-text text-muted mb-2">Busca por nome: mínimo de 5 caracteres, somente pessoas ativas.</small>
                <div id="busca-pessoa-status" class="form-text"></div>
                <div id="busca-pessoa-resultados" class="list-group mt-2"></div>
            </div>
        </div>
    </div>
</div>
