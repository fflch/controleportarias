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
            'destino'        => 'required',
            'codpes'         => ['nullable', 'integer', function ($attribute, $value, $fail) {
                if (! $this->pessoaReplicado) {
                    $fail('NºUSP não encontrado na base USP. Use o botão "Buscar pessoa".');
                }
            }],
            'nome'           => 'required_without:codpes',
            'documento'      => 'required_without:codpes|nullable|string|max:50',
            'tipo_documento' => ['nullable', 'required_with:documento', Rule::in(Item::TIPOS_DOCUMENTO)],
            'patrimonio'     => ['nullable', function ($attribute, $value, $fail) {
                if (! $this->patrimonioExiste($value)) {
                    $fail('Patrimônio não encontrado na base USP.');
                }
            }],
            'numero_serie'   => 'nullable',
            'observacao'     => 'required_without:patrimonio',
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
            'observacao.required_without' => 'A observação é obrigatória quando não há número de patrimônio.',
            'fotos.max' => 'Você pode enviar no máximo 10 fotos por vez.',
            'fotos.*.starts_with' => 'Uma das fotos enviadas não está em um formato válido. (formatos aceitos jpeg e png)',
            'fotos.*.max' => 'Uma das fotos enviadas excede o tamanho máximo permitido (2MB).',
        ];
    }
}
