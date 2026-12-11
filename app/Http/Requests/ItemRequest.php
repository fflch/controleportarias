<?php

namespace App\Http\Requests;

use App\Models\Item;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Uspdev\Replicado\Bempatrimoniado;
use Uspdev\Replicado\Pessoa;

class ItemRequest extends FormRequest
{
    // pessoa encontrada no replicado para o NºUSP enviado em cada card,
    // por prefixo de Item::PESSOAS (ausente se não informado ou não encontrado)
    private array $pessoasReplicado = [];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Gate::any(['admin', 'portaria']);
    }

    protected function prepareForValidation(): void
    {

        // equipamentos: patrimônio só com dígitos (para comparar repetidos) e
        // linhas totalmente vazias descartadas
        $this->merge(['equipamentos' => collect($this->input('equipamentos', []))
            ->filter(fn ($e) => is_array($e))
            ->map(fn ($e) => [
                'patrimonio' => preg_replace('/\D/', '', (string) ($e['patrimonio'] ?? '')) ?: null,
                'numero_serie' => trim((string) ($e['numero_serie'] ?? '')) ?: null,
                'descricao' => trim((string) ($e['descricao'] ?? '')) ?: null,
            ])
            ->filter(fn ($e) => array_filter($e))
            ->values()
            ->all()]);

        foreach (array_keys(Item::PESSOAS) as $p) {
            // sem documento não faz sentido guardar o tipo (o select sempre envia um valor)
            if (blank($this->input("{$p}_documento"))) {
                $this->merge(["{$p}_tipo_documento" => null]);
            }

            // O NºUSP é somente leitura na tela, mas o bloqueio é só no navegador:
            // confere no replicado e usa o nome de lá, para que NºUSP e nome sempre
            // correspondam à mesma pessoa
            $codpes = (string) $this->input("{$p}_codpes");
            if ($codpes !== '' && ctype_digit($codpes)) {
                $pessoa = $this->buscarPessoa((int) $codpes);
                if ($pessoa) {
                    $this->pessoasReplicado[$p] = $pessoa;
                    $this->merge(["{$p}_nome" => $pessoa['nome']]);
                }
            }
        }
    }

    // dump() retorna array, false (não encontrado) ou, no modo fake sem fixture
    // para o método, uma string — só um array com o mesmo codpes vale
    private function buscarPessoa(int $codpes): ?array
    {
        $pessoa = Pessoa::dump($codpes, ['codpes', 'nompesttd']);

        if (! is_array($pessoa) || (int) ($pessoa['codpes'] ?? 0) !== $codpes) {
            return null;
        }

        return ['codpes' => $codpes, 'nome' => trim($pessoa['nompesttd'] ?? '')];
    }

    // origem e destino podem ser escolhidos na lista ou digitados: compara sem
    // diferenciar maiúsculas/minúsculas e com espaços repetidos reduzidos a um
    private function mesmoLocal(?string $origem, ?string $destino): bool
    {
        $normalizar = fn (?string $s) => mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $s)));

        return $normalizar($origem) === $normalizar($destino);
    }

    // aceita "200.106863" ou "200106863"; dump() retorna array quando encontra,
    // false quando não encontra e, no modo fake sem fixture, uma string
    private function patrimonioExiste(?string $patrimonio): bool
    {
        $numpat = preg_replace('/\D/', '', (string) $patrimonio);

        return $numpat !== '' && is_array(Bempatrimoniado::dump($numpat));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->regrasPessoas() + [
            'origem'         => 'required',
            'destino'        => ['required', function ($attribute, $value, $fail) {
                if ($this->mesmoLocal($this->input('origem'), $value)) {
                    $fail('O destino deve ser diferente da origem.');
                }
            }],
            'equipamentos'   => 'required|array|min:1',
            'equipamentos.*.patrimonio' => ['nullable', 'distinct', function ($attribute, $value, $fail) {
                if (! $this->patrimonioExiste($value)) {
                    $fail('Patrimônio ' . substr($value, 0, 3) . '.' . substr($value, 3) . ' não encontrado na base USP.');
                }
            }],
            'equipamentos.*.numero_serie' => 'nullable|string|max:255',
            'equipamentos.*.descricao' => 'nullable|string|max:255|required_without:equipamentos.*.patrimonio',
            'observacao'     => 'nullable',
            'fotos'          => 'nullable|array|max:10',
            'fotos.*'        => 'nullable|string|starts_with:data:image/jpeg;base64,,data:image/png;base64,|max:2800000',
        ];
    }

    // mesmas regras para cada pessoa: com NºUSP (conferido no replicado) ou com nome + documento
    private function regrasPessoas(): array
    {
        $regras = [];
        foreach (Item::PESSOAS as $p => $titulo) {
            $regras["{$p}_codpes"] = ['nullable', 'integer', function ($attribute, $value, $fail) use ($p, $titulo) {
                if (! isset($this->pessoasReplicado[$p])) {
                    $fail("{$titulo}: NºUSP não encontrado na base USP. Use o botão \"Buscar pessoa\".");
                }
            }];
            $regras["{$p}_nome"] = "required_without:{$p}_codpes|nullable|string|max:255";
            $regras["{$p}_documento"] = "required_without:{$p}_codpes|nullable|string|max:50";
            $regras["{$p}_tipo_documento"] = ['nullable', "required_with:{$p}_documento", Rule::in(Item::TIPOS_DOCUMENTO)];
        }

        return $regras;
    }

    // mensagens das pessoas, com o título do card para saber de qual pessoa é o erro
    private function mensagensPessoas(): array
    {
        $mensagens = [];
        foreach (Item::PESSOAS as $p => $titulo) {
            $mensagens += [
                "{$p}_codpes.integer" => "{$titulo}: o NºUSP deve ser um número inteiro.",
                "{$p}_nome.required_without" => "{$titulo}: o nome é obrigatório quando não há NºUSP.",
                "{$p}_nome.max" => "{$titulo}: o nome deve ter no máximo 255 caracteres.",
                "{$p}_documento.required_without" => "{$titulo}: o documento é obrigatório quando não há NºUSP.",
                "{$p}_documento.max" => "{$titulo}: o documento deve ter no máximo 50 caracteres.",
                "{$p}_tipo_documento.required_with" => "{$titulo}: informe o tipo do documento.",
                "{$p}_tipo_documento.in" => "{$titulo}: tipo de documento inválido.",
            ];
        }

        return $mensagens;
    }

    public function messages(): array
    {
        return $this->mensagensPessoas() + [
            'origem.required' => 'O campo origem é obrigatório.',
            'destino.required' => 'O campo destino é obrigatório.',
            'equipamentos.required' => 'Adicione pelo menos um equipamento.',
            'equipamentos.min' => 'Adicione pelo menos um equipamento.',
            'equipamentos.*.patrimonio.distinct' => 'Há patrimônio repetido na lista de equipamentos.',
            'equipamentos.*.descricao.required_without' => 'Informe a descrição do equipamento sem patrimônio.',
            'equipamentos.*.descricao.max' => 'A descrição do equipamento deve ter no máximo 255 caracteres.',
            'equipamentos.*.numero_serie.max' => 'O número de série deve ter no máximo 255 caracteres.',
            'fotos.max' => 'Você pode enviar no máximo 10 fotos por vez.',
            'fotos.*.starts_with' => 'Uma das fotos enviadas não está em um formato válido. (formatos aceitos jpeg e png)',
            'fotos.*.max' => 'Uma das fotos enviadas excede o tamanho máximo permitido (2MB).',
        ];
    }
}
