{{-- Lista de equipamentos do registro (ao menos um). O patrimônio é consultado no replicado
     (botão Buscar ou Enter) e entra na lista; "Adicionar sem patrimônio" cria uma linha
     para bem sem plaqueta. A lista é montada por busca-replicado.blade.php.
     Parâmetro: $equipamentos (array de ['patrimonio', 'numero_serie', 'descricao']). --}}
<div class="mb-3">
    <label class="form-label" for="patrimonio">Adicionar patrimônio</label>
    <div class="form-row">
        <div class="col-md-4">
            <input type="text" class="form-control" id="patrimonio" autocomplete="off">
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-outline-primary" id="buscar">
                <i class="fas fa-search"></i> Buscar e adicionar
            </button>
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-outline-secondary" id="adicionar-sem-patrimonio">
                <i class="fas fa-plus"></i> Adicionar sem patrimônio
            </button>
        </div>
    </div>
</div>

<div class="mb-3">
    <label class="form-label">Equipamentos <span class="badge badge-secondary" id="total-equipamentos">0</span></label>
    <div class="table-responsive">
        <table class="table table-sm table-bordered mb-0" id="lista-equipamentos"
            data-equipamentos='@json(array_values($equipamentos))'>
            <thead class="thead-light">
                <tr>
                    <th style="width: 120px">Patrimônio</th>
                    <th>Número de série</th>
                    <th>Descrição</th>
                    <th style="width: 50px"></th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    <small class="form-text text-muted" id="lista-equipamentos-vazia">
        Nenhum equipamento adicionado. Adicione pelo menos um.
    </small>
</div>
