<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Uspdev\Replicado\Bempatrimoniado;
use Uspdev\Replicado\Pessoa;
use Uspdev\Replicado\Replicado;
use Uspdev\Replicado\Estrutura;

// Consultas ao replicado usadas pelos botões Buscar dos formulários de itens
class ReplicadoController extends Controller
{
    // busca por nome exige um mínimo de caracteres para não varrer a tabela PESSOA
    private const MIN_CARACTERES_NOME = 5;

    // Busca de pessoa: pelo NºUSP (exata) ou pelo nome (fonética, só ativos)
    public function pessoas(Request $request)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $busca = trim($request->string('q')->toString());

        // Obs.: em erro de consulta o replicado encerra a requisição com die()
        // (resposta não-JSON), tratada no front como erro de consulta.
        if ($busca === '') {
            return response()->json([]);
        }

        if (ctype_digit($busca)) {
            // NºUSP: busca exata pela chave primária (barata), em toda a base.
            // dump() retorna array, false (não encontrado) ou, no modo fake sem
            // fixture para o método, uma string — só arrays seguem adiante.
            $pessoa = Pessoa::dump((int) $busca, ['codpes', 'nompesttd']);
            $resultado = is_array($pessoa) && (int) ($pessoa['codpes'] ?? 0) === (int) $busca
                ? [$pessoa]
                : [];
        } else {
            // Nome: busca fonética só entre ativos e com mínimo de caracteres,
            // pois a consulta não tem limite no SQL (a resposta traz só 10)
            if (mb_strlen($busca) < self::MIN_CARACTERES_NOME) {
                return response()->json([]);
            }
            $resultado = Pessoa::procurarPorCodigoOuNome($busca, true);
        }

        if (! is_array($resultado)) { // ex.: modo fake sem dados para o método
            return response()->json([]);
        }

        return response()->json(
            collect($resultado)
                ->filter(fn ($p) => is_array($p) && isset($p['codpes'], $p['nompesttd']))
                ->take(10)
                ->map(fn ($p) => [
                    'codpes' => (int) $p['codpes'],
                    'nome' => trim($p['nompesttd']),
                ])
                ->values()
        );
    }

    // Setores ativos da unidade (REPLICADO_CODUNDCLG), só o nome (nomset),
    // usados como sugestões nos campos origem/destino dos formulários de itens.
    // Fica em cache por um dia, pois a lista muda pouco.
    public function setores()
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        $codund = Replicado::getConfig('codundclg');

        // sem unidade configurada a consulta não teria filtro;
        if (empty($codund)) {
            return response()->json([]);
        }

        $resultado = Estrutura::listarSetores($codund);

        if (! is_array($resultado)) {
            return response()->json([]);
        }

        return response()->json(
            collect(is_array($resultado) ? $resultado : [])
            ->pluck('nomset')
            ->map(fn ($nome) => trim((string) $nome))
            ->filter()
            ->unique()
            ->values()
            ->all()
        );

    }

    // Busca de patrimônio
    public function patrimonios(Request $request)
    {
        abort_unless(Gate::any(['admin', 'portaria']), 403);

        // aceita "200.106863", "200106863" — guarda só os dígitos
        $numpat = preg_replace('/\D/', '', $request->string('q')->toString());

        if ($numpat === '') {
            return response()->json([]);
        }

        // dump() retorna array, false (não encontrado) ou, no modo fake sem
        // fixture para o método, uma string — só arrays seguem adiante
        return response()->json(
            collect([Bempatrimoniado::dump($numpat)])
                ->filter(fn ($b) => is_array($b) && isset($b['numpat']))
                ->map(fn ($b) => $this->formatarBem($b, $numpat))
                ->values()
        );
    }

    // $numpat é o número consultado: a busca é exata pela chave, então o bem
    // retornado é sempre esse. O campo numpat do replicado é decimal e pode vir
    // como "200111198.0000", que não serve para comparar com o que foi digitado.
    private function formatarBem(array $bem, string $numpat): array
    {
        // array_filter sem callback remove os nulls/vazios de uma vez
        $detalhes = array_filter([
            'Situação' => $bem['stabem'] ?? null,
            'Marca' => $bem['epfmarpat'] ?? null,
            'Origem' => $bem['epforibem'] ?? null,
        ]);

        // numidfpat = número de série da etiqueta do bem (quando existir)
        $serie = trim((string) ($bem['numidfpat'] ?? ''));

        return [
            'numpat' => $numpat,
            // marca + modelo, para identificar o bem na lista de equipamentos
            'descricao' => trim(($bem['epfmarpat'] ?? '') . ' ' . ($bem['modpat'] ?? '')) ?: null,
            'detalhes' => $detalhes + ($serie !== '' ? ['Série' => $serie] : []),
            'numero_serie' => $serie !== '' ? $serie : null, // null quando o bem não tem série
        ];
    }
}
