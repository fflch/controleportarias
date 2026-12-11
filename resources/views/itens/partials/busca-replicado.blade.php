{{-- Consultas ao replicado: janela "Buscar pessoa" (itens/partials/modal-busca-pessoa), por NºUSP ou nome,
     que preenche NºUSP e nome do card de pessoa (itens/partials/card-pessoa) cujo botão a abriu; e lista de equipamentos (itens/partials/campo-equipamentos), em que
     o botão Buscar consulta o patrimônio e o acrescenta à lista --}}
{{-- Usado em itens/create e itens/edit via @include dentro de @section('javascripts_bottom') --}}
{{-- Depende do jQuery carregado pelo laravel-usp-theme --}}
<script>
$(function () {
    // deixa só os dígitos — aceita "200.106863", "200106863", " 200.106.863 "
    const soDigitos = s => s.replace(/\D/g, '');

    // indicador visual (ícone + texto); o texto vai como nó de texto, sem HTML com dados externos
    function controlarIndicador($el) {
        const mostrar = (classeIcone, texto, tag = 'i') => {
            const $icone = $('<' + tag + '>', { class: classeIcone + ' mr-1' });
            if (tag === 'span') $icone.attr('role', 'status');
            $el.empty().append($icone, document.createTextNode(texto)).show();
        };

        return {
            carregando(texto) {
                mostrar('spinner-border spinner-border-sm text-secondary', texto, 'span');
            },
            sucesso(texto) { mostrar('fas fa-check-circle text-success', texto); },
            aviso(texto)   { mostrar('fas fa-exclamation-circle text-warning', texto); },
            erro(texto = 'não foi possível consultar agora, tente de novo') {
                mostrar('fas fa-times-circle text-danger', texto);
            },
            limpar() { $el.empty().hide(); },
        };
    }

    // indicador criado logo abaixo do campo
    function criarIndicador($campo, id) {
        const $el = $('<div>', { id: id, class: 'form-text' }).hide();
        $campo.closest('.mb-3').append($el);
        return controlarIndicador($el);
    }

    // usa a origem da página: o tema põe <base href="APP_URL">, e se o endereço
    // acessado for outro (ex.: localhost x 127.0.0.1) a requisição iria para outra
    // origem, sem o cookie de sessão, e falharia
    function buscar(url, q) {
        return $.ajax({ url: window.location.origin + url, data: { q: q }, dataType: 'json' });
    }

    // ---------- Cards de pessoa (autorizador e portador) ----------
    // cada card tem campos {alvo}_codpes, {alvo}_nome...; o NºUSP é somente leitura:
    // só é preenchido ao escolher uma pessoa na janela abaixo
    const campoPessoa = (alvo, campo) => $('#' + alvo + '_' + campo);

    // Limpar: para registrar quem não tem NºUSP ou desfazer uma escolha errada
    $('.limpar-pessoa').on('click', function () {
        const alvo = $(this).data('alvo');
        campoPessoa(alvo, 'codpes').val('');
        campoPessoa(alvo, 'nome').val('');
    });

    // ---------- Janela "Buscar pessoa" (NºUSP ou nome) ----------
    const MIN_CARACTERES_NOME = 5; // mesmo mínimo do ReplicadoController::pessoas
    const $modal = $('#modal-busca-pessoa');
    const $termo = $('#busca-pessoa-termo');
    const $btnModal = $('#busca-pessoa-btn');
    const $resultados = $('#busca-pessoa-resultados');
    const statusModal = controlarIndicador($('#busca-pessoa-status').hide());
    let alvoPessoa = null; // card que abriu a janela (autorizador ou portador)

    function buscarNoModal() {
        const q = $.trim($termo.val());
        $resultados.empty();
        if (q === '') {
            statusModal.aviso('informe o NºUSP ou o nome');
            return;
        }
        if (!/^\d+$/.test(q) && q.length < MIN_CARACTERES_NOME) {
            statusModal.aviso('para buscar por nome, digite ao menos ' + MIN_CARACTERES_NOME + ' caracteres');
            return;
        }
        $btnModal.prop('disabled', true);
        statusModal.carregando('buscando na base USP…');
        buscar('/replicado/pessoas', q)
            .done(function (pessoas) {
                if (!pessoas.length) {
                    statusModal.aviso('nenhuma pessoa encontrada');
                    return;
                }
                statusModal.sucesso(pessoas.length + ' resultado(s) — clique para selecionar'
                    + (pessoas.length === 10 ? ' (mostrando os 10 primeiros, refine a busca)' : ''));
                $resultados.append(pessoas.map(p =>
                    $('<button>', { type: 'button', class: 'list-group-item list-group-item-action' })
                        .text(p.codpes + ' - ' + p.nome)
                        .data('pessoa', p)
                ));
            })
            .fail(function () { statusModal.erro(); })
            .always(function () { $btnModal.prop('disabled', false); });
    }

    $btnModal.on('click', buscarNoModal);

    $termo.on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            buscarNoModal();
        }
    });

    // escolher um resultado preenche o card que abriu a janela e a fecha
    $resultados.on('click', '.list-group-item', function () {
        const pessoa = $(this).data('pessoa');
        campoPessoa(alvoPessoa, 'codpes').val(pessoa.codpes);
        campoPessoa(alvoPessoa, 'nome').val(pessoa.nome);
        $modal.modal('hide');
    });

    // a cada abertura guarda qual card a abriu, mostra no título para quem é a
    // busca e começa limpa, com o cursor no campo de busca
    $modal.on('show.bs.modal', function (e) {
        const $botao = $(e.relatedTarget);
        alvoPessoa = $botao.data('alvo');
        $('#modal-busca-pessoa-titulo').text('Buscar pessoa - ' + $botao.data('titulo'));
        $termo.val('');
        $resultados.empty();
        statusModal.limpar();
    });
    $modal.on('shown.bs.modal', function () { $termo.trigger('focus'); });

    // ---------- Equipamentos (lista) ----------
    const $patrimonio = $('#patrimonio');
    const $buscar = $('#buscar');
    const $tabela = $('#lista-equipamentos');
    const $corpo = $tabela.find('tbody');
    const statusBem = criarIndicador($patrimonio, 'status-patrimonio');

    // máscara 000.000000: só dígitos, ponto após os 3 primeiros e no máximo mais 6
    const mascaraPatrimonio = v => {
        const d = soDigitos(v).slice(0, 9);
        return d.length > 3 ? d.slice(0, 3) + '.' + d.slice(3) : d;
    };

    // estado da lista: vem do banco (edit) ou de old() quando a validação falha;
    // jQuery já converte o JSON do atributo data-equipamentos
    let equipamentos = ($tabela.data('equipamentos') || []).map(e => ({
        patrimonio: soDigitos(String(e.patrimonio || '')),
        numero_serie: e.numero_serie || '',
        descricao: e.descricao || '',
    }));

    // campo editável de uma linha; o name usa a posição na lista (equipamentos[0][...])
    function campoLinha(i, campo, attrs = {}) {
        return $('<input>', $.extend({
            type: 'text',
            class: 'form-control form-control-sm',
            name: 'equipamentos[' + i + '][' + campo + ']',
            maxlength: 255,
            'data-index': i,
            'data-campo': campo,
        }, attrs)).val(equipamentos[i][campo]);
    }

    // redesenha a tabela inteira (mantém os names numerados em sequência após remoções)
    function desenharLista() {
        $corpo.empty();
        equipamentos.forEach(function (e, i) {
            const $tdPatrimonio = $('<td>', { class: 'align-middle' }).append(
                $('<input>', { type: 'hidden', name: 'equipamentos[' + i + '][patrimonio]' }).val(e.patrimonio),
                e.patrimonio
                    ? document.createTextNode(mascaraPatrimonio(e.patrimonio))
                    : $('<span>', { class: 'text-muted', text: 'sem patrimônio' })
            );
            const $remover = $('<button>', {
                type: 'button',
                class: 'btn btn-sm btn-outline-danger remover-equipamento',
                title: 'Remover da lista',
                'data-index': i,
            }).append($('<i>', { class: 'fas fa-times' }));

            $corpo.append($('<tr>').append(
                $tdPatrimonio,
                $('<td>').append(campoLinha(i, 'numero_serie')),
                // sem patrimônio a descrição é o que identifica o bem: obrigatória
                $('<td>').append(campoLinha(i, 'descricao', e.patrimonio ? {} : {
                    required: true,
                    placeholder: 'descreva o equipamento',
                })),
                $('<td>', { class: 'align-middle text-center' }).append($remover)
            ));
        });

        $('#total-equipamentos').text(equipamentos.length);
        $('#lista-equipamentos-vazia').toggle(equipamentos.length === 0);
        $tabela.toggle(equipamentos.length > 0);
    }

    // o que é digitado nas linhas vai para o estado (para sobreviver a remoções)
    $corpo.on('input', 'input[data-campo]', function () {
        equipamentos[$(this).data('index')][$(this).data('campo')] = $(this).val();
    });

    $corpo.on('click', '.remover-equipamento', function () {
        equipamentos.splice($(this).data('index'), 1);
        desenharLista();
    });

    $('#adicionar-sem-patrimonio').on('click', function () {
        equipamentos.push({ patrimonio: '', numero_serie: '', descricao: '' });
        desenharLista();
        $corpo.find('input[data-campo="descricao"]').last().trigger('focus');
    });

    const jaNaLista = numpat => equipamentos.some(e => e.patrimonio === numpat);

    const resumoBem = bem =>
        Object.entries(bem.detalhes).map(([k, v]) => k + ': ' + v).join(' | ')
        || 'patrimônio ' + mascaraPatrimonio(bem.numpat);

    let buscando = false; // evita duas consultas ao mesmo tempo (ex.: Enter repetido do leitor)

    function buscarPatrimonio() {
        if (buscando) return;
        const digitos = soDigitos($patrimonio.val());
        if (digitos === '') {
            statusBem.aviso('informe o patrimônio');
            return;
        }
        if (jaNaLista(digitos)) {
            statusBem.aviso('patrimônio ' + mascaraPatrimonio(digitos) + ' já está na lista');
            return;
        }
        buscando = true;
        $buscar.prop('disabled', true);
        statusBem.carregando('consultando patrimônio…');
        buscar('/replicado/patrimonios', digitos)
            .done(function (bens) {
                const bem = bens[0]; // busca exata: no máximo um bem
                if (!bem) {
                    statusBem.aviso('patrimônio ' + mascaraPatrimonio(digitos) + ' não encontrado');
                    return;
                }
                if (!jaNaLista(bem.numpat)) {
                    equipamentos.push({
                        patrimonio: bem.numpat,
                        numero_serie: bem.numero_serie || '',
                        descricao: bem.descricao || '',
                    });
                    desenharLista();
                }
                statusBem.sucesso('adicionado — ' + resumoBem(bem));
                // pronto para o próximo (digitação ou leitor de código de barras)
                $patrimonio.val('').trigger('focus');
            })
            .fail(function () { statusBem.erro(); })
            .always(function () {
                buscando = false;
                $buscar.prop('disabled', false);
            });
    }

    $buscar.on('click', buscarPatrimonio);

    // Enter no campo patrimônio busca e adiciona em vez de enviar o formulário
    $patrimonio.on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            buscarPatrimonio();
        }
    });

    $patrimonio.attr({ maxlength: 10, inputmode: 'numeric', placeholder: '000.000000' });

    $patrimonio.on('input', function () {
        const formatado = mascaraPatrimonio($patrimonio.val());
        if ($patrimonio.val() !== formatado) $patrimonio.val(formatado);
    });

    // patrimônio digitado mas não adicionado seria perdido ao salvar: avisa em vez de enviar
    $patrimonio.closest('form').on('submit', function (e) {
        if (soDigitos($patrimonio.val()) !== '') {
            e.preventDefault();
            statusBem.aviso('clique em "Buscar e adicionar" para incluir este patrimônio, ou apague o campo');
            $patrimonio.trigger('focus');
        }
    });

    desenharLista();
});
</script>
