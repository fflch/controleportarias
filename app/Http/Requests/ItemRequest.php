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
    // pessoa encontrada no replicado para o NºUSP enviado (null se não encontrada)
    private ?array $pessoaReplicado = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Gate::any(['admin', 'portaria']);
    }

    protected function prepareForValidation(): void
    {
        // sem documento não faz sentido guardar o tipo (o select sempre envia um valor)
        if (blank($this->documento)) {
            $this->merge(['tipo_documento' => null]);
        }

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

        // O NºUSP é somente leitura na tela, mas o bloqueio é só no navegador:
        // confere no replicado e usa o nome de lá, para que NºUSP e nome sempre
        // correspondam à mesma pessoa
        if (filled($this->codpes) && ctype_digit((string) $this->codpes)) {
            $this->pessoaReplicado = $this->buscarPessoa((int) $this->codpes);
            if ($this->pessoaReplicado) {
                $this->merge(['nome' => $this->pessoaReplicado['nome']]);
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
        return [
            'origem'         => 'required',
            'destino'        => ['required', function ($attribute, $value, $fail) {
                if ($this->mesmoLocal($this->input('origem'), $value)) {
                    $fail('O destino deve ser diferente da origem.');
                }
            }],
            'codpes'         => ['nullable', 'integer', function ($attribute, $value, $fail) {
                if (! $this->pessoaReplicado) {
                    $fail('NºUSP não encontrado na base USP. Use o botão "Buscar pessoa".');
                }
            }],
            'nome'           => 'required_without:codpes',
            'documento'      => 'required_without:codpes|nullable|string|max:50',
            'tipo_documento' => ['nullable', 'required_with:documento', Rule::in(Item::TIPOS_DOCUMENTO)],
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

    public function messages(): array
    {
        return [
            'origem.required' => 'O campo origem é obrigatório.',
            'destino.required' => 'O campo destino é obrigatório.',
            'codpes.integer' => 'O NºUSP deve ser um número inteiro.',
            'nome.required_without' => 'O nome é obrigatório quando não há NºUSP.',
            'documento.required_without' => 'O documento é obrigatório quando não há NºUSP.',
            'tipo_documento.required_with' => 'Informe o tipo do documento.',
            'tipo_documento.in' => 'Tipo de documento inválido.',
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
