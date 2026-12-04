{{-- Consultas ao replicado: janela "Buscar pessoa" (itens/partials/modal-busca-pessoa), por NºUSP ou nome,
     que preenche NºUSP e nome; e botão Buscar do Patrimônio (preenche a série) --}}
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

    // ---------- Campos do card Pessoa ----------
    // o NºUSP é somente leitura: só é preenchido ao escolher uma pessoa na janela abaixo
    const $codpes = $('#codpes');
    const $nome = $('#nome');

    // Limpar: para registrar quem não tem NºUSP ou desfazer uma escolha errada
    $('#limpar-pessoa').on('click', function () {
        $codpes.val('');
        $nome.val('');
    });

    // ---------- Janela "Buscar pessoa" (NºUSP ou nome) ----------
    const MIN_CARACTERES_NOME = 5; // mesmo mínimo do ReplicadoController::pessoas
    const $modal = $('#modal-busca-pessoa');
    const $termo = $('#busca-pessoa-termo');
    const $btnModal = $('#busca-pessoa-btn');
    const $resultados = $('#busca-pessoa-resultados');
    const statusModal = controlarIndicador($('#busca-pessoa-status').hide());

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

    // escolher um resultado preenche o card Pessoa e fecha a janela
    $resultados.on('click', '.list-group-item', function () {
        const pessoa = $(this).data('pessoa');
        $codpes.val(pessoa.codpes);
        $nome.val(pessoa.nome);
        $modal.modal('hide');
    });

    // a cada abertura começa limpa, com o cursor no campo de busca
    $modal.on('show.bs.modal', function () {
        $termo.val('');
        $resultados.empty();
        statusModal.limpar();
    });
    $modal.on('shown.bs.modal', function () { $termo.trigger('focus'); });

    // ---------- Patrimônio (botão Buscar) ----------
    const $patrimonio = $('#patrimonio');
    const $serie = $('#numero_serie');
    const $buscar = $('#buscar');
    const statusBem = criarIndicador($patrimonio, 'status-patrimonio');

    const resumoBem = bem =>
        Object.entries(bem.detalhes).map(([k, v]) => k + ': ' + v).join(' | ')
        || 'patrimônio ' + bem.numpat + ' encontrado';

    function buscarPatrimonio() {
        $serie.val(''); // série do bem anterior não vale para a nova busca
        const digitos = soDigitos($patrimonio.val());
        if (digitos === '') {
            statusBem.aviso('informe o patrimônio');
            return;
        }
        $buscar.prop('disabled', true);
        statusBem.carregando('consultando patrimônio…');
        buscar('/replicado/patrimonios', digitos)
            .done(function (bens) {
                const bem = bens[0]; // busca exata: no máximo um bem
                if (!bem) {
                    statusBem.aviso('patrimônio não encontrado');
                    return;
                }
                if (bem.numero_serie) {
                    $serie.val(bem.numero_serie);
                }
                statusBem.sucesso(resumoBem(bem));
            })
            .fail(function () { statusBem.erro(); })
            .always(function () { $buscar.prop('disabled', false); });
    }

    $buscar.on('click', buscarPatrimonio);

    // Enter no campo patrimônio busca em vez de enviar o formulário
    $patrimonio.on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            buscarPatrimonio();
        }
    });

    // máscara 000.000000: só dígitos, ponto após os 3 primeiros e no máximo mais 6
    const mascaraPatrimonio = v => {
        const d = soDigitos(v).slice(0, 9);
        return d.length > 3 ? d.slice(0, 3) + '.' + d.slice(3) : d;
    };

    function aplicarMascara() {
        const formatado = mascaraPatrimonio($patrimonio.val());
        if ($patrimonio.val() !== formatado) $patrimonio.val(formatado);
    }

    $patrimonio.attr({ maxlength: 10, inputmode: 'numeric', placeholder: '000.000000' });
    aplicarMascara(); // valor vindo do banco (só dígitos) ou de old()

    $patrimonio.on('input', function () {
        aplicarMascara();
        statusBem.limpar(); // resultado exibido deixa de valer quando o número é alterado
    });
});
</script>
