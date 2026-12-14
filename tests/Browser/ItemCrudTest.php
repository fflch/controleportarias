<?php

namespace Tests\Browser;

use App\Models\Item;
use App\Models\Predio;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

// Com REPLICADO_FAKE=1 (CI): NºUSP 111111 = Lucas Andrade Ferreira e qualquer
// patrimônio consultado existe (fixture Bempatrimoniado.dump)
class ItemCrudTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * Cria um arquivo de imagem fake e o copia para um caminho
     * com a extensão correta, necessário para que o navegador
     * (via Dusk attach) detecte o MIME type certo ao ler o arquivo.
     */
    private function fakeImagePath(string $nomeArquivo, int $largura = 640, int $altura = 480): string
    {
        $fake = UploadedFile::fake()->image($nomeArquivo, $largura, $altura);
        $destino = sys_get_temp_dir() . '/' . Str::uuid() . '_' . $nomeArquivo;
        copy($fake->getPathname(), $destino);
        return $destino;
    }

    // origem/destino interno são Select2 com texto livre: define o valor direto no select
    private function escolherSetor(Browser $browser, string $campo, string $valor): void
    {
        $browser->script(sprintf(
            "$('#%s').append(new Option(%s, %s, true, true)).trigger('change');",
            $campo, json_encode($valor), json_encode($valor)
        ));
    }

    // prédio em que o usuário está: menu do topo (o item faz POST em /meu-predio/{id})
    private function escolherPredio(Browser $browser, string $atual, string $novo): void
    {
        $browser->clickLink($atual)
            ->waitForLink($novo)
            ->clickLink($novo)
            ->waitForText("Você está no prédio {$novo}.");
    }

    private function preencherPessoas(Browser $browser, string $autorizador, string $portador): void
    {
        $browser->type('autorizador_nome', $autorizador)
            ->select('autorizador_tipo_documento', 'CPF')
            ->type('autorizador_documento', '12345678900')
            ->type('portador_nome', $portador)
            ->select('portador_tipo_documento', 'RG')
            ->type('portador_documento', '852963741');
    }

    /**
     * Fluxo completo:
     * - cadastro de prédios e escolha do prédio no topo
     * - saída para outro prédio: validação, equipamentos (com e sem patrimônio), foto,
     *   remoção de foto, edição
     * - recebimento no prédio de destino com divergência
     * - entrada externa com NºUSP (nome vem do replicado)
     * - saída externa (destino em texto livre, sem Select2)
     * - exclusão
     */
    public function test_crud(): void
    {
        $this->browse(function (Browser $browser) {
            $foto1Path = $this->fakeImagePath('foto1.jpeg');
            $foto2Path = $this->fakeImagePath('foto2.png');

            // Login como admin (SENHAUNICA_ADMINS)
            $browser->visit('/login')
                ->type('#callback', 'http://controleportarias/callback')
                ->type('#loginUsuario', '1111')
                ->press('Login')
                ->pause(100);

            // Sem prédio escolhido não é possível registrar
            $browser->visit('/itens/create?tipo=saida')
                ->assertPathIs('/itens')
                ->assertSee('Escolha no topo da tela o prédio em que você está antes de registrar.');

            // Cadastro de prédios (admin)
            $browser->visit('/predios');
            foreach (['Prédio A', 'Prédio B'] as $nome) {
                $browser->type('nome', $nome)
                    ->press('Cadastrar')
                    ->waitForText('Prédio cadastrado com sucesso!');
            }
            $browser->type('nome', 'Prédio A')
                ->press('Cadastrar')
                ->waitForText('Já existe um prédio com esse nome.');

            $predioB = Predio::where('nome', 'Prédio B')->firstOrFail();

            $this->escolherPredio($browser, 'Escolha seu prédio', 'Prédio A');

            // ---------- Saída para outro prédio ----------
            $browser->clickLink('Registrar saída')
                ->assertPathIs('/itens/create')
                ->assertSee('Registrar saída')
                ->assertSee('Pessoa - Saída autorizada por:')
                ->assertSee('Pessoa - Retirado por:');

            // validação: sem origem/destino, pessoas e equipamentos
            $browser->press('Salvar')
                ->waitForText('O campo origem é obrigatório.')
                ->assertSee('Escolha o prédio de destino.')
                ->assertSee('Saída autorizada por: o nome é obrigatório quando não há NºUSP.')
                ->assertSee('Retirado por: o documento é obrigatório quando não há NºUSP.')
                ->assertSee('Adicione pelo menos um equipamento.');

            $this->escolherSetor($browser, 'origem', 'ADM-FFLCH');
            $this->escolherSetor($browser, 'destino', 'Letras');
            // rádio custom do Bootstrap: o clique vai no rótulo, que cobre o input
            $browser->click('label[for="destino_tipo_interno"]')
                ->select('destino_predio_id', (string) $predioB->id);
            $this->preencherPessoas($browser, 'Chefe do Setor', 'Zé Ninguém');

            // equipamento com patrimônio (consulta o replicado) e um sem patrimônio
            $browser->type('#patrimonio', '200999999')
                ->press('Buscar e adicionar')
                ->waitForText('200.999999')
                ->press('Adicionar sem patrimônio')
                ->type('input[name="equipamentos[1][descricao]"]', 'Monitor sem plaqueta')
                ->type('input[name="equipamentos[1][numero_serie]"]', '7895324')
                ->type('observacao', 'Texto sobre o item');

            // foto (reduzida no navegador antes de anexar)
            $browser->attach('#arquivo', $foto1Path)
                ->waitFor('.foto-thumb', 5)
                ->assertVisible('.foto-thumb img');

            $browser->press('Salvar')
                ->waitForText('Registro salvo com sucesso!')
                ->assertPathIs('/itens')
                ->assertSee('Prédio A - ADM-FFLCH')
                ->assertSee('Prédio B - Letras')
                ->assertSee('Em trânsito')
                ->assertSee('Zé Ninguém');

            $saida = Item::latest('id')->firstOrFail();

            // detalhes: foto servida por /fotos/{id}
            $browser->visit("/itens/{$saida->id}")
                ->assertSee("Registro nº {$saida->id}")
                ->assertPresent('.foto-thumb-img');

            // exclui a foto pelo X
            $browser->press('✕')
                ->acceptDialog()
                ->waitForText('Foto removida com sucesso!')
                ->assertMissing('.foto-thumb-img');

            // edita: muda quem retirou e sobe uma nova foto
            $browser->clickLink('Editar')
                ->assertSee('Editar Registro')
                ->type('portador_nome', 'Zé Ninguém-editado')
                ->attach('#arquivo', $foto2Path)
                ->waitFor('.foto-thumb', 5)
                ->press('Salvar')
                ->waitForText('Registro editado com sucesso!')
                ->assertSee('Zé Ninguém-editado')
                ->assertPresent('.foto-thumb-img');

            // ---------- Recebimento no prédio de destino ----------
            $this->escolherPredio($browser, 'Prédio A', 'Prédio B');

            $browser->clickLink('A receber')
                ->assertPathIs('/receber')
                ->assertSee('A receber - Prédio B')
                ->assertSee('Prédio A - ADM-FFLCH');

            $browser->clickLink('Receber')
                ->assertSee("Receber registro nº {$saida->id}")
                ->assertMissing('#obs-obrigatoria');

            // desmarca o 2º equipamento: observação passa a ser obrigatória
            $browser->script("document.querySelectorAll('.equipamento-recebido')[1].click();");
            $browser->assertVisible('#obs-obrigatoria')
                ->type('observacao_recebimento', 'O monitor não chegou.')
                ->press('Confirmar recebimento')
                ->waitForText("Recebimento do registro nº {$saida->id} confirmado com divergência.")
                ->assertSee('Nada em trânsito para este prédio.');

            $browser->visit("/itens/{$saida->id}")
                ->assertSee('Recebido')
                ->assertSee('Com divergência')
                ->assertSee('O monitor não chegou.')
                ->assertSee('Não chegou');

            // ---------- Entrada externa (com NºUSP) ----------
            $browser->clickLink('Entrada externa')
                ->assertSee('Registrar entrada externa')
                ->assertSee('Pessoa - Entrada autorizada por:')
                ->assertSee('Pessoa - Entregue por:');

            // NºUSP é somente leitura (preenchido pela janela "Buscar pessoa");
            // o servidor confere no replicado e grava o nome de lá
            $browser->script("document.getElementById('autorizador_codpes').value = '111111'");
            $browser->type('origem', 'Fornecedor X');
            $this->escolherSetor($browser, 'destino', 'Almoxarifado');
            $this->preencherPessoas($browser, 'Nome digitado que será substituído', 'Entregador');
            $browser->press('Adicionar sem patrimônio')
                ->type('input[name="equipamentos[0][descricao]"]', 'Notebook novo')
                ->press('Salvar')
                ->waitForText('Registro salvo com sucesso!')
                ->assertSee('Fornecedor X (externo)')
                ->assertSee('Prédio B - Almoxarifado')
                ->assertSee('Lucas Andrade Ferreira')
                ->assertSee('111111')
                ->assertDontSee('Nome digitado que será substituído');

            // ---------- Saída externa ----------
            $browser->clickLink('Registrar saída')
                ->click('label[for="destino_tipo_externo"]')
                ->assertMissing('#grupo-destino-predio')
                ->assertMissing('#grupo-destino-setor')
                ->assertVisible('#destino_externo');
            $this->escolherSetor($browser, 'origem', 'Almoxarifado');
            $browser->type('#destino_externo', 'Assistência técnica Y');
            $this->preencherPessoas($browser, 'Chefe do Setor', 'Técnico');
            $browser->press('Adicionar sem patrimônio')
                ->type('input[name="equipamentos[0][descricao]"]', 'Impressora')
                ->press('Salvar')
                ->waitForText('Registro salvo com sucesso!')
                ->assertSee('Assistência técnica Y (externo)')
                ->assertSee('Saída concluída');

            // ---------- Exclusão (admin) ----------
            $browser->visit("/itens/{$saida->id}")
                ->press('Apagar')
                ->acceptDialog()
                ->waitForText('Registro apagado com sucesso!')
                ->assertPathIs('/itens');

            $this->assertNull(Item::find($saida->id));
            $this->assertSame(2, Item::count());
        });
    }
}
