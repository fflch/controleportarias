<script>
// Select2 nos campos origem/destino. Usa a classe .select-setor (e não .select2,
// que o script.js do tema já inicializa sem o modo tags).
$(function () {
    // Seleciona o texto digitado: reaproveita a opção se já existir (mesmo texto,
    // sem diferenciar maiúsculas), senão cria uma opção nova com o texto livre.
    function selecionarTexto($select, texto) {
        const existente = $select.find('option').filter(function () {
            return $(this).val().toLowerCase() === texto.toLowerCase();
        });

        if (existente.length) {
            $select.val(existente.first().val());
        } else {
            $select.append(new Option(texto, texto, true, true));
        }
        $select.trigger('change');
    }

    // Carrega os setores do replicado (ReplicadoController::setores) e acrescenta
    // às opções, sem repetir o valor que já está selecionado no campo.
    // Usa a origem da página pelo mesmo motivo de busca-replicado (tag <base> do tema).
    function carregarSetores() {
        $.ajax({ url: window.location.origin + '/replicado/setores', dataType: 'json' })
            .done(function (setores) {
                $('.select-setor').each(function () {
                    const $select = $(this);
                    const existentes = $select.find('option').map(function () {
                        return $(this).val().toLowerCase();
                    }).get();

                    (setores || []).forEach(function (nome) {
                        if (!existentes.includes(nome.toLowerCase())) {
                            $select.append(new Option(nome, nome, false, false));
                        }
                    });
                });
            });
        // em caso de falha o campo continua aceitando texto livre
    }

    $('.select-setor').each(function () {
        const $select = $(this);
        let escolheuItem = false;
        let textoDigitado = '';

        $select.select2({
            theme: 'bootstrap4',
            language: 'pt-BR',
            width: '100%',
            placeholder: 'Digite ou selecione um setor',
            allowClear: true,
            tags: true, // permite texto livre, além dos setores da lista
            createTag: function (params) {
                const termo = $.trim(params.term);
                return termo === '' ? null : { id: termo, text: termo, newTag: true };
            },
        });

        // Por padrão o Select2 só aceita o texto livre com Enter ou clique na opção;
        // ao sair do campo (Tab, clique fora) ele apaga o que foi digitado.
        // Aqui o texto digitado é mantido quando o campo fecha sem escolha de item.
        $select.on('select2:opening', function () {
            escolheuItem = false;
            textoDigitado = '';
        });
        $select.on('select2:selecting', function () {
            escolheuItem = true;
        });
        $select.on('select2:closing', function () {
            // lido aqui porque o Select2 limpa o campo de busca ao fechar
            textoDigitado = $.trim($select.data('select2').dropdown.$search.val() || '');
        });
        $select.on('select2:close', function () {
            if (!escolheuItem && textoDigitado !== '') {
                selecionarTexto($select, textoDigitado);
            }
        });
    });

    carregarSetores();
});
</script>
